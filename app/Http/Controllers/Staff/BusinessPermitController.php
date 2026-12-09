<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BarangaySetting;
use App\Models\BusinessPermit;
use App\Models\Payment;
use App\Models\OfficialReceipt;
use App\Models\ReceiptSeries;
use App\Support\Treasury;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BusinessPermitController extends Controller
{
    /** Shared validation prevents the list and CSV export from drifting apart. */
    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(BusinessPermit::STATUSES)],
            'reference' => ['nullable', 'string', 'max:60'],
            'business_name' => ['nullable', 'string', 'max:200'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => array_merge(['nullable', 'date_format:Y-m-d'], $request->filled('from') ? ['after_or_equal:from'] : []),
        ]);
        return $filters;
    }

    private function filteredPermits(array $filters): \Illuminate\Database\Eloquent\Builder
    {
        $query = BusinessPermit::query()->latest('created_at')->latest('id');
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['reference'])) {
            $query->where('reference', 'like', '%' . str_replace(['%', '_'], ['\%', '\_'], $filters['reference']) . '%');
        }
        if (!empty($filters['business_name'])) {
            $query->where('business_name', 'like', '%' . $filters['business_name'] . '%');
        }
        if (!empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }
        return $query;
    }

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        return view('staff.permits.business-permit.index', [
            'permits' => $this->filteredPermits($filters)->paginate(15)->withQueryString(),
            'filters' => $filters,
            'statuses' => BusinessPermit::STATUSES,
        ]);
    }

    /** Only operational metadata. Private applicant fields are never exported. */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $query = $this->filteredPermits($filters);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'business_permit_summary_exported', 'details' => ['filters' => $filters]]);
        return response()->streamDownload(function () use ($query) {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Reference', 'Business Name', 'Owner', 'Status', 'Submitted At', 'Approved At', 'Released At'], ',', '"', '');
            foreach ($query->lazy(200) as $item) {
                $escape = static fn($value) => preg_match('/^[=+@\-]/', (string)$value) ? "'" . $value : $value;
                fputcsv($stream, [
                    $escape($item->reference),
                    $escape($item->business_name),
                    $escape($item->owner_name),
                    $escape($item->statusLabel()),
                    $item->created_at?->toDateTimeString(),
                    $item->approved_at?->toDateTimeString(),
                    $item->released_at?->toDateTimeString(),
                ], ',', '"', '');
            }
            fclose($stream);
        }, 'barangay-business-permits-' . now()->format('Ymd') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function show(BusinessPermit $businessPermit): View
    {
        $businessPermit->load('approver');
        return view('staff.permits.business-permit.show', [
            'businessPermit' => $businessPermit,
            'assessedFee' => Treasury::assessedFee($businessPermit),
            'paidTotal' => Treasury::paidTotal($businessPermit),
            'payments' => $businessPermit->payments()->with(['receipt.voidedBy', 'receiver'])->latest('id')->get(),
            'hasActiveSeries' => ReceiptSeries::where('is_active', true)->exists(),
            'paymentMethods' => config('treasury.methods'),
        ]);
    }

    public function updateStatus(Request $request, BusinessPermit $businessPermit): RedirectResponse
    {
        $values = $request->validate([
            'status' => ['required', Rule::in(['under_review', 'approved', 'rejected'])],
            'note' => ['nullable', 'string', 'max:1000'],
            'assessed_fee' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ]);

        $transitionMap = [
            'pending' => ['under_review', 'rejected'],
            'under_review' => ['approved', 'rejected'],
        ];

        $status = $values['status'];
        if (in_array($status, ['rejected'], true) && empty(trim($values['note'] ?? ''))) {
            return back()->withErrors(['note' => 'A reason is required for this action.']);
        }

        DB::transaction(function () use ($businessPermit, $transitionMap, $status, $values, $request) {
            $locked = BusinessPermit::lockForUpdate()->findOrFail($businessPermit->id);
            abort_unless(in_array($status, $transitionMap[$locked->status] ?? [], true), 422, 'Invalid status transition.');
            $old = $locked->status;
            $locked->status = $status;
            if ($status === 'approved') {
                $locked->approved_by = $request->user()->id;
                $locked->approved_at = now();
                if (array_key_exists('assessed_fee', $values) && $values['assessed_fee'] !== null) {
                    $locked->assessed_fee = $values['assessed_fee'];
                }
                // Generate permit number upon approval
                $locked->permit_number = 'BP-' . now()->format('ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(8));
                Treasury::assess($locked);
            }
            if ($status === 'rejected') {
                $locked->application_data = array_merge($locked->application_data, ['rejection_reason' => $values['note']]);
            }
            $locked->save();
            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'business_permit_status_changed',
                'details' => ['reference' => $locked->reference, 'from' => $old, 'to' => $status],
            ]);
        });

        return back()->with('success', 'Business permit updated.');
    }

    public function prepare(Request $request, BusinessPermit $businessPermit): RedirectResponse
    {
        DB::transaction(function () use ($request, $businessPermit) {
            $locked = BusinessPermit::lockForUpdate()->findOrFail($businessPermit->id);
            abort_unless($locked->status === 'approved', 422, 'Permit must be approved first.');

            $fee = Treasury::assessedFee($locked);
            if ($fee !== null) {
                $balance = Treasury::balance($locked);
                abort_if(($balance ?? 0) > 0, 422, 'Outstanding balance of '.number_format($balance, 2).' must be settled before release.');
            }

            // Generate permit number if not already generated
            if (!$locked->permit_number) {
                $locked->permit_number = 'BP-' . now()->format('ymd') . '-' . strtoupper(\Illuminate\Support\Str::random(8));
            }

            $locked->status = 'released';
            $locked->released_at = now();
            $locked->save();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'business_permit_prepared',
                'details' => ['reference' => $locked->reference, 'permit_number' => $locked->permit_number],
            ]);
        });

        return redirect()->route('staff.business-permits.print', $businessPermit);
    }

    public function print(BusinessPermit $businessPermit): View
    {
        abort_unless($businessPermit->status === 'released', 403);

        $barangay = BarangaySetting::current();
        $data = $businessPermit->application_data;

        return view('staff.permits.business-permit.print', compact('businessPermit', 'barangay', 'data'));
    }
}