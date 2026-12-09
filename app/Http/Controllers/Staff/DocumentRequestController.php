<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BarangaySetting;
use App\Models\DocumentIssuance;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\DocumentTemplate;
use App\Support\DocumentVerification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentRequestController extends Controller
{
    /** Shared validation prevents the request list and CSV export from drifting apart. */
    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'status'=>['nullable',Rule::in(DocumentRequest::STATUSES)],
            'type'=>'nullable|integer|exists:document_types,id',
            'reference'=>'nullable|string|max:60',
            'from'=>'nullable|date_format:Y-m-d',
            'to'=>array_merge(['nullable','date_format:Y-m-d'], $request->filled('from') ? ['after_or_equal:from'] : []),
        ]);
        return $filters;
    }

    private function filteredRequests(array $filters): \Illuminate\Database\Eloquent\Builder
    {
        $query = DocumentRequest::query()->with('type')->latest('created_at')->latest('id');
        if (!empty($filters['status'])) $query->where('status', $filters['status']);
        if (!empty($filters['type'])) $query->where('document_type_id', $filters['type']);
        if (!empty($filters['reference'])) {
            $query->where('reference', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['reference']).'%');
        }
        if (!empty($filters['from'])) $query->whereDate('created_at', '>=', $filters['from']);
        if (!empty($filters['to'])) $query->whereDate('created_at', '<=', $filters['to']);
        return $query;
    }

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        return view('staff.requests.index', [
            'requests'=>$this->filteredRequests($filters)->paginate(15)->withQueryString(),
            'types'=>DocumentType::orderBy('sort_order')->get(),
            'filters'=>$filters,
            'statuses'=>DocumentRequest::STATUSES,
        ]);
    }

    /** Only operational metadata. Private applicant fields are never exported. */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $query = $this->filteredRequests($filters);
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'request_summary_exported','details'=>['filters'=>$filters]]);
        return response()->streamDownload(function () use ($query) {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Reference','Document','Status','Submitted At','Approved At','Released At'], ',', '"', '');
            foreach ($query->lazy(200) as $item) {
                $escape = static fn ($value) => preg_match('/^[=+@\-]/', (string)$value) ? "'".$value : $value;
                fputcsv($stream, [
                    $escape($item->reference), $escape($item->type?->name ?? ''),
                    $escape($item->statusLabel()), $item->created_at?->toDateTimeString(),
                    $item->approved_at?->toDateTimeString(), $item->released_at?->toDateTimeString(),
                ], ',', '"', '');
            }
            fclose($stream);
        }, 'barangay-requests-'.now()->format('Ymd').'.csv', [
            'Content-Type'=>'text/csv; charset=UTF-8',
            'Cache-Control'=>'private, no-store, max-age=0',
        ]);
    }

    public function show(DocumentRequest $documentRequest): View
    {
        return view('staff.requests.show', [
            'documentRequest'=>$documentRequest->load(['type.template','statusLogs','approver','reviewer','issuance.voidedBy','issuances.voidedBy','resident','notificationDeliveries']),
            // Enough for the picker without loading the whole registry; names are not exported.
            'residents'=>\App\Models\Resident::query()->orderBy('last_name')->orderBy('first_name')->limit(300)->get(['id','first_name','middle_name','last_name','suffix','purok_id','residency_since']),
            'assessedFee'=>\App\Support\Treasury::assessedFee($documentRequest),
            'paidTotal'=>\App\Support\Treasury::paidTotal($documentRequest),
            'waiverOptions'=>\App\Support\Treasury::eligibleWaivers($documentRequest->resident),
            'payments'=>$documentRequest->payments()->with(['receipt.voidedBy','receiver'])->latest('id')->get(),
            'hasActiveSeries'=>\App\Models\ReceiptSeries::where('is_active', true)->exists(),
            'paymentMethods'=>config('treasury.methods'),
        ]);
    }

    /** Attach an application encoded online to the matching registry record. */
    public function linkResident(Request $request, DocumentRequest $documentRequest): RedirectResponse
    {
        $data = $request->validate(['resident_id'=>['required','integer','exists:residents,id']]);

        DB::transaction(function () use ($request, $documentRequest, $data) {
            $locked = DocumentRequest::lockForUpdate()->findOrFail($documentRequest->id);
            abort_if($locked->resident_id !== null, 422, 'This request is already linked to a registry resident.');
            $locked->resident_id = $data['resident_id'];
            $locked->save();
            AuditLog::create([
                'user_id'=>$request->user()->id,
                'document_request_id'=>$locked->id,
                'action'=>'request_resident_linked',
                'details'=>['resident_id'=>$data['resident_id'],'source'=>$locked->source],
            ]);
        });

        return back()->with('success','Application linked to the registry record.');
    }

    /** Void a request entered in error; only before a document has been prepared. */
    public function void(Request $request, DocumentRequest $documentRequest): RedirectResponse
    {
        $data = $request->validate(['reason'=>['required','string','min:5','max:1000']]);

        DB::transaction(function () use ($request, $documentRequest, $data) {
            $locked = DocumentRequest::lockForUpdate()->findOrFail($documentRequest->id);
            abort_unless(
                in_array($locked->status, ['pending','under_review','needs_correction','approved'], true),
                422,
                'Only requests that have not been prepared for release can be voided.',
            );
            $old = $locked->status;
            $locked->status = 'voided';
            $locked->staff_note = $data['reason'];
            $locked->save();
            $locked->statusLogs()->create([
                'user_id'=>$request->user()->id,
                'from_status'=>$old,
                'to_status'=>'voided',
                'note'=>$data['reason'],
            ]);
            AuditLog::create([
                'user_id'=>$request->user()->id,
                'document_request_id'=>$locked->id,
                'action'=>'request_voided',
                'details'=>['from'=>$old,'reason'=>$data['reason']],
            ]);
        });

        return back()->with('success','Request voided and closed.');
    }

    public function updateStatus(Request $request, DocumentRequest $documentRequest): RedirectResponse
    {
        $values = $request->validate([
            'status'=>['required',Rule::in(['under_review','needs_correction','approved','rejected'])],
            'note'=>'nullable|string|max:1000',
            'verified_requirements'=>'exclude_unless:status,approved|accepted',
        ]);
        $transitionMap = [
            'pending'=>['under_review','needs_correction','rejected'],
            'under_review'=>['needs_correction','approved','rejected'],
            'needs_correction'=>['under_review','rejected'],
        ];
        $status = $values['status'];
        if (in_array($status, ['rejected','needs_correction'], true) && empty(trim($values['note'] ?? ''))) {
            return back()->withErrors(['note'=>'A reason is required for this action.']);
        }
        DB::transaction(function () use ($documentRequest,$transitionMap,$status,$values,$request) {
            $locked = DocumentRequest::lockForUpdate()->findOrFail($documentRequest->id);
            abort_unless(in_array($status,$transitionMap[$locked->status] ?? [],true),422,'Invalid status transition.');
            $old = $locked->status;
            $locked->status = $status;
            $locked->reviewed_by = $request->user()->id;
            $locked->staff_note = $values['note'] ?? null;
            if ($status === 'approved') {
                $locked->approved_by=$request->user()->id;
                $locked->approved_at=now();
                // Freeze the fee now: a later schedule change must not reprice
                // a request that was already assessed.
                \App\Support\Treasury::assess($locked);
            }
            if ($status === 'rejected') $locked->rejection_reason=$values['note'];
            $locked->save();
            $locked->statusLogs()->create(['user_id'=>$request->user()->id,'from_status'=>$old,'to_status'=>$status,'note'=>$values['note'] ?? null]);
            AuditLog::create(['user_id'=>$request->user()->id,'document_request_id'=>$locked->id,'action'=>'status_changed','details'=>['from'=>$old,'to'=>$status]]);
        });
        return back()->with('success','Request updated.');
    }

    public function prepare(Request $request, DocumentRequest $documentRequest): RedirectResponse
    {
        DB::transaction(function () use ($request, $documentRequest) {
            $locked = DocumentRequest::lockForUpdate()->findOrFail($documentRequest->id);
            abort_unless(in_array($locked->status,['approved','ready_for_release'],true),422,'Request must be approved first.');
            $issue = $locked->issuances()->latest('id')->first();
            if (! $issue || $issue->isVoided()) {
                $issue = DocumentIssuance::create(['document_request_id'=>$locked->id, 'print_count'=>0]);
            }
            // Once prepared, freeze the approved wording and signatory. Never silently rewrite an issued copy.
            if (!$issue->snapshot) {
                $issue->snapshot = $this->capturePrintSnapshot($locked);
            }
            $issue->printed_by=$request->user()->id;
            $issue->printed_at=now();
            $issue->print_count++;
            $issue->save();
            DocumentVerification::ensureIdentity($issue);
            if ($locked->status === 'approved') {
                $locked->status='ready_for_release';
                $locked->save();
                $locked->statusLogs()->create(['user_id'=>$request->user()->id,'from_status'=>'approved','to_status'=>'ready_for_release','note'=>'Print preparation / external cedula processing recorded']);
            }
            AuditLog::create(['user_id'=>$request->user()->id,'document_request_id'=>$locked->id,'action'=>'document_prepared','details'=>['print_count'=>$issue->print_count,'is_official_print'=>$locked->type->is_printable]]);
        });
        return redirect()->route('staff.requests.print',$documentRequest);
    }

    /** Immutable document content once preparation begins; encrypted in storage. */
    private function capturePrintSnapshot(DocumentRequest $record): array
    {
        $record->loadMissing(['type.template','resident']);
        $barangay = BarangaySetting::current();
        $data = $record->personal_data;
        $extra = $data['extra'] ?? [];
        $replacements = [
            '{{name}}' => $record->applicantName(),
            '{{address}}' => (string)($data['address'] ?? ''),
            '{{age}}' => !empty($data['date_of_birth']) ? (string)(int)\Carbon\CarbonImmutable::parse($data['date_of_birth'])->diffInYears(today()) : '',
            '{{date_of_birth}}' => (string)($data['date_of_birth'] ?? ''),
            '{{civil_status}}' => (string)($data['civil_status'] ?? ''),
            '{{nationality}}' => (string)($data['nationality'] ?? ''),
            '{{suffix}}' => (string)($data['suffix'] ?? ''),
            '{{purpose}}' => (string)($data['purpose'] ?? ''),
            '{{date}}' => now()->format('F j, Y'),
            '{{reference}}' => $record->reference,
            // Tenure certificates read tenure from the linked registry record.
            '{{residency_since}}' => $record->resident?->residency_since?->format('F j, Y') ?? '',
            '{{residency_months}}' => $record->resident?->residency_since
                ? (string) (int) $record->resident->residency_since->diffInMonths(today())
                : '',
            // Phase 1: Resident certificate extra fields
            '{{school_or_employer}}' => (string)($extra['school_or_employer'] ?? ''),
            '{{purpose_detail}}' => (string)($extra['purpose_detail'] ?? ''),
            '{{visited_office}}' => (string)($extra['visited_office'] ?? ''),
            '{{visit_date}}' => (string)($extra['visit_date'] ?? ''),
            '{{visit_purpose}}' => (string)($extra['visit_purpose'] ?? ''),
            '{{spouse_name}}' => (string)($extra['spouse_name'] ?? ''),
            '{{cohabitation_since}}' => (string)($extra['cohabitation_since'] ?? ''),
            '{{solo_parent_id}}' => (string)($extra['solo_parent_id'] ?? ''),
            '{{children_count}}' => (string)($extra['children_count'] ?? ''),
            '{{children_ages}}' => (string)($extra['children_ages'] ?? ''),
            '{{senior_id}}' => (string)($extra['senior_id'] ?? ''),
            '{{birth_date_verification}}' => (string)($extra['birth_date_verification'] ?? ''),
            '{{pwd_id}}' => (string)($extra['pwd_id'] ?? ''),
            '{{disability_type}}' => (string)($extra['disability_type'] ?? ''),
            '{{monthly_income}}' => (string)($extra['monthly_income'] ?? ''),
            '{{income_source}}' => (string)($extra['income_source'] ?? ''),
            '{{household_size}}' => (string)($extra['household_size'] ?? ''),
            // Single status conditional
            '{{cohabitation_info}}' => !empty($extra['spouse_name']) ? "Cohabiting with: {$extra['spouse_name']} since {$extra['cohabitation_since']}." : '',
        ];
        $template = $record->type->template;
        return [
            'title' => $template?->title ?? strtoupper($record->type->name),
            'body' => $template ? strtr($template->body, $replacements) : '',
            'footer' => $template?->footer ?? '',
            'barangay' => [
                'name' => $barangay->name,
                'municipality' => $barangay->municipality,
                'province' => $barangay->province,
                'signatory_name' => $barangay->signatory_name,
                'signatory_title' => $barangay->signatory_title,
            ],
            'prepared_at' => now()->toIso8601String(),
        ];
    }

    /** Claim/release slip for a document already released to its applicant. */
    public function claimSlip(DocumentRequest $documentRequest): View
    {
        abort_unless($documentRequest->status === 'released', 403, 'Only released documents have a claim slip.');

        $documentRequest->load(['type', 'payments.receipt', 'issuances.releasedBy']);

        $issuance = $documentRequest->issuances
            ->whereNull('voided_at')
            ->sortByDesc('id')
            ->first() ?? $documentRequest->issuance;

        $receipts = $documentRequest->payments
            ->reject(fn (\App\Models\Payment $payment) => $payment->isVoided())
            ->map(fn (\App\Models\Payment $payment) => $payment->receipt)
            ->filter()
            ->values();

        return view('staff.requests.claim-slip', [
            'documentRequest' => $documentRequest,
            'issuance' => $issuance,
            'receipts' => $receipts,
            'assessedFee' => \App\Support\Treasury::assessedFee($documentRequest),
            'paidTotal' => \App\Support\Treasury::paidTotal($documentRequest),
            'balance' => \App\Support\Treasury::balance($documentRequest),
            'barangay' => BarangaySetting::current(),
        ]);
    }

    public function print(DocumentRequest $documentRequest): View
    {
        abort_unless(in_array($documentRequest->status,['ready_for_release','released'],true),403);
        $documentRequest->load(['type.template','approver','issuance']);

        $issuance = $documentRequest->issuance;
        abort_if($issuance?->isVoided(), 403);
        if ($issuance) {
            DocumentVerification::ensureIdentity($issuance);
        }

        $snapshot = $documentRequest->issuance?->snapshot;
        if ($snapshot) {
            $template = new DocumentTemplate([
                'title'=>$snapshot['title'], 'body'=>$snapshot['body'], 'footer'=>$snapshot['footer'],
            ]);
            $barangay = new BarangaySetting($snapshot['barangay']);
            $body = $snapshot['body'];
        } else {
            // Existing preparations created before the snapshot migration remain printable.
            $template = $documentRequest->type->template;
            $barangay = BarangaySetting::current();
            $body = $this->capturePrintSnapshot($documentRequest)['body'];
        }
        return view('staff.requests.print', [
            'documentRequest'=>$documentRequest,
            'barangay'=>$barangay,
            'template'=>$template,
            'body'=>$body,
            'issuance'=>$issuance,
            'verifyUrl'=>$issuance ? DocumentVerification::url($issuance) : null,
            'verifyCode'=>$issuance ? DocumentVerification::code($issuance) : null,
            'qrSvg'=>($issuance && $documentRequest->type->is_printable) ? DocumentVerification::qrSvg($issuance) : null,
        ]);
    }

    /** Void the current copy and prepare a replacement with a new control number. */
    public function reissue(Request $request, DocumentRequest $documentRequest): RedirectResponse
    {
        $data = $request->validate(['reason'=>['required','string','min:10','max:1000']]);

        $replacement = DB::transaction(function () use ($request, $documentRequest, $data) {
            $locked = DocumentRequest::lockForUpdate()->findOrFail($documentRequest->id);
            abort_unless(
                in_array($locked->status, ['ready_for_release','released'], true),
                422,
                'Only a prepared or released document can be voided and reissued.',
            );

            $current = $locked->issuances()->whereNull('voided_at')->latest('id')->first();
            abort_unless($current, 422, 'This request has no prepared document to reissue.');
            DocumentVerification::ensureIdentity($current);

            $current->forceFill([
                'voided_at'=>now(),
                'voided_by'=>$request->user()->id,
                'void_reason'=>$data['reason'],
            ])->save();

            $replacement = DocumentIssuance::create([
                'document_request_id'=>$locked->id,
                'print_count'=>1,
                'printed_by'=>$request->user()->id,
                'printed_at'=>now(),
                'snapshot'=>$this->capturePrintSnapshot($locked),
                'reissued_from_id'=>$current->id,
            ]);
            DocumentVerification::ensureIdentity($replacement);

            $current->superseded_by_id = $replacement->id;
            $current->save();

            $oldStatus = $locked->status;
            $locked->status = 'ready_for_release';
            $locked->released_at = null;
            $locked->save();

            $locked->statusLogs()->create([
                'user_id'=>$request->user()->id,
                'from_status'=>$oldStatus,
                'to_status'=>'ready_for_release',
                'note'=>'Document '.$current->control_number.' voided and reissued as '.$replacement->control_number.': '.$data['reason'],
            ]);

            AuditLog::create([
                'user_id'=>$request->user()->id,
                'document_request_id'=>$locked->id,
                'action'=>'issuance_reissued',
                'details'=>[
                    'voided_control_number'=>$current->control_number,
                    'new_control_number'=>$replacement->control_number,
                    'reason'=>$data['reason'],
                ],
            ]);

            return $replacement;
        });

        return redirect()->route('staff.requests.show', $documentRequest)
            ->with('success', 'Old copy voided. New control number '.$replacement->control_number.'.');
    }

    public function release(Request $request, DocumentRequest $documentRequest): RedirectResponse
    {
        DB::transaction(function () use ($documentRequest,$request) {
            $locked = DocumentRequest::lockForUpdate()->findOrFail($documentRequest->id);
            abort_unless($locked->status === 'ready_for_release',422,'Only prepared requests may be released.');
            $issuance = DocumentIssuance::where('document_request_id',$locked->id)->whereNull('voided_at')->latest('id')->firstOrFail();
            $locked->status='released';
            $locked->released_at=now();
            $locked->save();
            $issuance->released_by=$request->user()->id;
            $issuance->released_at=now();
            $issuance->save();
            $locked->statusLogs()->create(['user_id'=>$request->user()->id,'from_status'=>'ready_for_release','to_status'=>'released','note'=>'Document released to applicant']);
            AuditLog::create(['user_id'=>$request->user()->id,'document_request_id'=>$locked->id,'action'=>'document_released']);
        });
        return back()->with('success','Issuance recorded as released.');
    }
}
