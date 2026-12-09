<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BarangaySetting;
use App\Models\BusinessPermit;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\OfficialReceipt;
use App\Models\Payment;
use App\Models\ReceiptSeries;
use App\Models\ServiceFee;
use App\Support\SimplePdf;
use App\Support\Treasury;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TreasuryController extends Controller
{
    public function index(): View
    {
        // Only settled requests drop off this list; released but unpaid ones stay visible.
        $awaiting = DocumentRequest::query()
            ->whereIn('status', ['approved', 'ready_for_release', 'released'])
            ->with(['type', 'payments'])
            ->latest('approved_at')
            ->limit(40)
            ->get()
            ->filter(fn (DocumentRequest $request) => (Treasury::balance($request) ?? 0) > 0)
            ->values();

        $awaitingPermits = BusinessPermit::query()
            ->whereIn('status', ['approved', 'released'])
            ->with('payments')
            ->latest('approved_at')
            ->limit(40)
            ->get()
            ->filter(fn (BusinessPermit $permit) => (Treasury::balance($permit) ?? 0) > 0)
            ->values();

        return view('staff.treasury.index', [
            'summary' => Treasury::dailySummary(today()),
            'awaiting' => $awaiting,
            'awaitingPermits' => $awaitingPermits,
            'series' => ReceiptSeries::withCount('receipts')->orderByDesc('is_active')->orderBy('code')->get(),
            'missingFees' => DocumentType::where('is_active', true)->whereDoesntHave('fees')->orderBy('sort_order')->get(),
        ]);
    }

    public function fees(): View
    {
        return view('staff.treasury.fees', [
            'types' => DocumentType::with(['fees' => fn ($query) => $query->orderByDesc('effective_from')->orderByDesc('id')])
                ->orderBy('sort_order')->get(),
        ]);
    }

    public function storeFee(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'document_type_id' => ['required', 'integer', 'exists:document_types,id'],
            'amount' => ['required', 'numeric', 'min:0', 'max:100000'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        // Date casts are stored with a time component, so match the same value
        // instead of the bare Y-m-d posted by the form.
        $effectiveFrom = Carbon::createFromFormat('Y-m-d', $data['effective_from'])->startOfDay()->toDateTimeString();

        $fee = ServiceFee::updateOrCreate(
            ['document_type_id' => $data['document_type_id'], 'effective_from' => $effectiveFrom],
            ['amount' => $data['amount'], 'notes' => $data['notes'] ?? null, 'created_by' => $request->user()->id],
        );

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'service_fee_set',
            'details' => [
                'document_type_id' => $fee->document_type_id,
                'amount' => (float) $fee->amount,
                'effective_from' => $fee->effective_from->toDateString(),
            ],
        ]);

        return back()->with('success', 'Fee schedule updated for '.$fee->documentType?->name.'.');
    }

    public function storeSeries(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9-]+$/', 'unique:receipt_series,code'],
            'name' => ['required', 'string', 'max:80'],
            'next_number' => ['required', 'integer', 'min:1', 'max:999999'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // Only one series issues numbers at a time, so a new active series retires
        // the previous book instead of leaving two active series that silently
        // split collections.
        $series = DB::transaction(function () use ($data, $request) {
            $active = $request->boolean('is_active', true);

            if ($active) {
                ReceiptSeries::where('is_active', true)->update(['is_active' => false]);
            }

            return ReceiptSeries::create([
                'code' => strtoupper($data['code']),
                'name' => $data['name'],
                'next_number' => $data['next_number'],
                'is_active' => $active,
                'created_by' => $request->user()->id,
            ]);
        });

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'receipt_series_created',
            'details' => ['series_id' => $series->id, 'code' => $series->code, 'next_number' => $series->next_number],
        ]);

        return back()->with('success', 'Receipt series '.$series->code.' created.');
    }

    public function recordPayment(Request $request, $documentRequest): RedirectResponse
    {
        // Accept either a document request or a business permit: the treasury
        // module collects against both kinds of payable.
        if (! $documentRequest instanceof \App\Models\DocumentRequest && ! $documentRequest instanceof BusinessPermit) {
            $permit = BusinessPermit::find($documentRequest);
            $documentRequest = $permit ?: \App\Models\DocumentRequest::findOrFail($documentRequest);
        }

        $data = $request->validate([
            'amount_paid' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'waiver_basis' => ['nullable', Rule::in(array_keys(config('treasury.waivers')))],
            'waiver_reason' => ['nullable', 'string', 'max:300'],
            'method' => ['nullable', Rule::in(array_keys(config('treasury.methods')))],
            'reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = DB::transaction(function () use ($request, $documentRequest, $data) {
            $locked = $documentRequest instanceof BusinessPermit
                ? BusinessPermit::lockForUpdate()->findOrFail($documentRequest->id)
                : DocumentRequest::lockForUpdate()->findOrFail($documentRequest->id);
            abort_unless(
                in_array($locked->status, ['approved', 'ready_for_release', 'released'], true),
                422,
                'Payments are recorded only after the request is approved.',
            );

            // The amount assessed at approval is authoritative; the current schedule
            // only applies when the request was approved while no fee was set.
            $fee = Treasury::assess($locked);
            abort_if($fee === null, 422, 'No fee is configured for this service. Set the fee schedule first.');

            $balance = round(max(0, $fee - Treasury::paidTotal($locked)), 2);
            abort_if($balance <= 0, 422, 'This request is already fully settled.');

            $basis = $data['waiver_basis'] ?? null;
            $waived = 0.0;

            if ($basis) {
                // One lookup covers both eligibility and the percentage.
                $percent = Treasury::eligibleWaivers($locked->resident)[$basis] ?? null;

                abort_if(
                    $percent === null,
                    422,
                    'That waiver basis is not recorded on the linked resident\'s registry record.',
                );
                abort_if(
                    $locked->payments()->whereNotNull('waiver_basis')->whereNull('voided_at')->exists(),
                    422,
                    'A fee waiver has already been applied to this request. Void that payment to change it.',
                );
                abort_if(trim((string) ($data['waiver_reason'] ?? '')) === '', 422, 'A reason is required for a fee waiver.');

                $waived = round($fee * $percent / 100, 2);
            }

            $paid = round((float) $data['amount_paid'], 2);

            abort_if($paid + $waived <= 0, 422, 'Enter an amount paid or a valid waiver.');
            abort_if(
                round($paid + $waived, 2) > round($balance, 2) + 0.001,
                422,
                'Payment plus waiver exceeds the outstanding balance of '.number_format($balance, 2).'.',
            );

            if ($paid > 0) {
                abort_if(trim((string) ($data['method'] ?? '')) === '', 422, 'Select how the payment was received.');
            }

            $payment = Payment::create([
                'document_request_id' => $locked instanceof \App\Models\DocumentRequest ? $locked->id : null,
                'business_permit_id' => $locked instanceof BusinessPermit ? $locked->id : null,
                'assessed_amount' => $fee,
                'amount_paid' => $paid,
                'waived_amount' => $waived,
                'waiver_basis' => $basis,
                'waiver_reason' => $basis ? $data['waiver_reason'] : null,
                'method' => $paid > 0 ? $data['method'] : null,
                'reference' => $data['reference'] ?? null,
                'paid_at' => now(),
                'received_by' => $request->user()->id,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($paid > 0) {
                $series = ReceiptSeries::where('is_active', true)->orderBy('id')->lockForUpdate()->first();
                abort_unless($series, 422, 'Create an active official receipt series before collecting payments.');

                $number = $series->next_number;
                $receipt = OfficialReceipt::create([
                    'receipt_series_id' => $series->id,
                    'payment_id' => $payment->id,
                    'receipt_number' => $series->formatNumber($number),
                    'amount' => $paid,
                    'issued_at' => now(),
                    'issued_by' => $request->user()->id,
                    'payor_name' => $locked instanceof BusinessPermit ? $locked->owner_name : $locked->applicantName(),
                ]);
                $series->increment('next_number');
                $payment->setRelation('receipt', $receipt);
            }

            AuditLog::create([
                'user_id' => $request->user()->id,
                'document_request_id' => $locked instanceof \App\Models\DocumentRequest ? $locked->id : null,
                'action' => 'payment_recorded',
                'details' => [
                    'payment_id' => $payment->id,
                    'assessed' => $fee,
                    'amount_paid' => $paid,
                    'waived' => $waived,
                    'waiver_basis' => $basis,
                    'method' => $payment->method,
                    'receipt' => $payment->receipt?->receipt_number,
                ],
            ]);

            return $payment;
        });

        return back()->with(
            'success',
            $payment->receipt
                ? 'Payment recorded. Official receipt '.$payment->receipt->receipt_number.'.'
                : 'Fee waiver recorded; no amount was collected.',
        );
    }

    /**
     * Void the financial record itself (cash or waiver). Its official receipt, if
     * any, is voided with it so the balance is outstanding again and the receipt
     * number stays on file rather than being reused.
     */
    public function voidPayment(Request $request, Payment $payment): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        $receiptNumber = DB::transaction(function () use ($request, $payment, $data) {
            $locked = Payment::with('receipt')->lockForUpdate()->findOrFail($payment->id);
            abort_if($locked->isVoided(), 422, 'This payment is already void.');

            $locked->forceFill([
                'voided_at' => now(),
                'voided_by' => $request->user()->id,
                'void_reason' => $data['reason'],
            ])->save();

            $receipt = $locked->receipt;

            if ($receipt) {
                abort_if($receipt->isVoided(), 422, 'This receipt is already void.');

                $receipt->forceFill([
                    'voided_at' => now(),
                    'voided_by' => $request->user()->id,
                    'void_reason' => $data['reason'],
                ])->save();
            }

            AuditLog::create([
                'user_id' => $request->user()->id,
                'document_request_id' => $locked->document_request_id,
                'action' => $receipt ? 'receipt_voided' : 'payment_voided',
                'details' => [
                    'receipt' => $receipt?->receipt_number,
                    'amount_paid' => (float) $locked->amount_paid,
                    'waived' => (float) $locked->waived_amount,
                    'reason' => $data['reason'],
                ],
            ]);

            return $receipt?->receipt_number;
        });

        return back()->with('success', $receiptNumber
            ? 'Receipt '.$receiptNumber.' voided. The balance is outstanding again.'
            : 'Waiver payment voided. The balance is outstanding again.');
    }

    /** Printable official receipt: the payor's copy, marked void when voided. */
    public function printReceipt(OfficialReceipt $receipt): View
    {
        $receipt->load(['series', 'issuer', 'voidedBy', 'payment.documentRequest.type']);

        return view('staff.treasury.receipt', [
            'receipt' => $receipt,
            'barangay' => BarangaySetting::current(),
            'methods' => config('treasury.methods'),
        ]);
    }

    public function daily(Request $request): View
    {
        $date = $this->reportDate($request);

        return view('staff.treasury.daily', [
            'summary' => Treasury::dailySummary($date),
            'methods' => config('treasury.methods'),
        ]);
    }

    /** Printable Report of Collections and Deposits with supporting registers. */
    public function report(Request $request): View
    {
        return view('staff.treasury.report', [
            'summary' => Treasury::dailySummary($this->reportDate($request)),
            'methods' => config('treasury.methods'),
            'barangay' => BarangaySetting::current(),
        ]);
    }

    /** Machine-readable copy of the day's official receipts. */
    public function exportCsv(Request $request): StreamedResponse
    {
        $date = $this->reportDate($request);
        $summary = Treasury::dailySummary($date);

        return response()->streamDownload(function () use ($summary) {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Date', 'OR Number', 'Series', 'Issued At', 'Payor', 'Service', 'Method', 'Amount', 'Status', 'Void Reason'], ',', '"', '');

            foreach ($summary['receipts'] as $receipt) {
                fputcsv($stream, [
                    $summary['date']->toDateString(),
                    $receipt->receipt_number,
                    $receipt->series?->code ?? '',
                    $receipt->issued_at?->format('H:i:s'),
                    $receipt->payor_name,
                    $this->receiptServiceLabel($receipt),
                    $receipt->payment?->method ?? '',
                    number_format((float) $receipt->amount, 2, '.', ''),
                    $receipt->isVoided() ? 'Voided' : 'Valid',
                    $receipt->void_reason ?? '',
                ], ',', '"', '');
            }

            fclose($stream);
        }, 'barangay-collections-'.$date->toDateString().'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /** PDF version of the filing report generated without a PDF package. */
    public function exportPdf(Request $request)
    {
        $date = $this->reportDate($request);
        $summary = Treasury::dailySummary($date);
        $barangay = BarangaySetting::current();
        $pdf = new SimplePdf();

        $pdf->heading(strtoupper($barangay->name));
        $pdf->text('Office of the Punong Barangay · Treasury', 9);
        $pdf->gap(4);
        $pdf->heading('REPORT OF COLLECTIONS AND DEPOSITS', 13);
        $pdf->text('Date: '.$date->format('F j, Y'), 10);
        $pdf->text('Total collected: PHP '.number_format($summary['collected'], 2).'   Valid ORs: '.$summary['valid_count'].'   Voided ORs: '.$summary['voided_count'], 9);
        $pdf->text('Amount waived: PHP '.number_format($summary['waived'], 2).'   Payments recorded: '.$summary['payments_count'], 9);
        $pdf->gap(6);

        $pdf->heading('OR SERIES RANGE UTILIZATION', 10);
        $pdf->table(
            ['Series', 'Name', 'From OR', 'To OR', 'Issued', 'Voided', 'Amount'],
            $summary['series_usage']->map(fn ($row) => [$row['code'], $row['name'], $row['from'], $row['to'], $row['issued'], $row['voided'], number_format($row['amount'], 2)])->all(),
            [52, 120, 75, 75, 45, 45, 80],
        );
        if ($summary['series_usage']->isEmpty()) {
            $pdf->text('No receipts issued on this date.', 9);
        }
        $pdf->gap(6);

        $pdf->heading('COLLECTIONS BY METHOD', 10);
        $pdf->table(
            ['Method', 'Payments', 'Collected', 'Waived'],
            $summary['by_method']->map(fn ($row, $method) => [ucfirst((string) ($method ?: 'No payment / full waiver')), $row['count'], number_format($row['paid'], 2), number_format($row['waived'], 2)])->values()->all(),
            [180, 80, 90, 90],
        );
        $pdf->gap(6);

        $pdf->heading('WAIVED-AMOUNT REGISTER', 10);
        $pdf->table(
            ['Payor', 'Service', 'Basis', 'Waived'],
            $summary['waivers']->map(fn (Payment $payment) => [
                $this->paymentPayor($payment),
                $this->paymentServiceLabel($payment),
                ucfirst(str_replace('_', ' ', (string) $payment->waiver_basis)),
                number_format((float) $payment->waived_amount, 2),
            ])->all(),
            [130, 150, 90, 80],
        );
        if ($summary['waivers']->isEmpty()) {
            $pdf->text('No waivers recorded on this date.', 9);
        }

        $pdf->addPage();
        $pdf->heading('OFFICIAL RECEIPTS ISSUED', 10);
        $pdf->table(
            ['OR Number', 'Time', 'Payor', 'Service', 'Amount', 'Status'],
            $summary['receipts']->map(fn (OfficialReceipt $receipt) => [
                $receipt->receipt_number,
                $receipt->issued_at?->format('H:i'),
                $receipt->payor_name,
                $this->receiptServiceLabel($receipt),
                number_format((float) $receipt->amount, 2),
                $receipt->isVoided() ? 'Voided' : 'Valid',
            ])->all(),
            [80, 50, 130, 140, 70, 60],
        );

        $pdf->gap(10);
        $pdf->heading('CASH-COUNT HANDOVER SHEET', 10);
        $pdf->text('System cash total: PHP '.number_format($summary['collected'], 2), 9);
        $pdf->table(
            ['Denomination', 'Count', 'Amount'],
            [['PHP 1,000', '', ''], ['PHP 500', '', ''], ['PHP 200', '', ''], ['PHP 100', '', ''], ['PHP 50', '', ''], ['PHP 20', '', ''], ['Coins', '', ''], ['TOTAL', '', '']],
            [160, 120, 140],
        );
        $pdf->gap(8);
        $pdf->text('Prepared by: ______________________________    Received by: ______________________________', 9);
        $pdf->text('Date/Time: ______________________________    Date/Time: ______________________________', 9);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="barangay-collections-'.$date->toDateString().'.pdf"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function reportDate(Request $request)
    {
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        return ! empty($data['date'])
            ? Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay()
            : today();
    }

    private function receiptServiceLabel(OfficialReceipt $receipt): string
    {
        return $receipt->payment?->documentRequest?->type?->name
            ?? $receipt->payment?->businessPermit?->business_name
            ?? '—';
    }

    private function paymentServiceLabel(Payment $payment): string
    {
        return $payment->documentRequest?->type?->name
            ?? $payment->businessPermit?->business_name
            ?? '—';
    }

    private function paymentPayor(Payment $payment): string
    {
        return $payment->documentRequest?->applicantName()
            ?? $payment->businessPermit?->owner_name
            ?? '—';
    }
}
