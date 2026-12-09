<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BlotterCase;
use App\Models\BlotterParty;
use App\Models\ConsentRecord;
use App\Models\DataProtectionOfficer;
use App\Models\DataSubjectRequest;
use App\Models\DocumentRequest;
use App\Models\PrivacyNoticeVersion;
use App\Models\Resident;
use App\Support\RequestAnonymizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PrivacyController extends Controller
{
    public function index(): View
    {
        return view('admin.privacy', [
            'notice' => PrivacyNoticeVersion::current(),
            'versions' => PrivacyNoticeVersion::with('createdBy')->latest('effective_at')->latest('id')->limit(20)->get(),
            'officer' => DataProtectionOfficer::current(),
            'officers' => DataProtectionOfficer::latest('designated_at')->limit(10)->get(),
            'consents' => ConsentRecord::with(['notice', 'recorder'])->latest('granted_at')->latest('id')->limit(50)->get(),
            'consentCount' => ConsentRecord::count(),
            'dsar' => DataSubjectRequest::with('handler')->latest('id')->limit(25)->get(),
            'retention' => config('privacy'),
            'lastPurge' => AuditLog::where('action', 'privacy_retention_purged')->latest('id')->first(),
            'activeRequests' => DocumentRequest::whereIn('status', DocumentRequest::ACTIVE_STATUSES)->count(),
        ]);
    }

    /** Publish a new notice version; existing consents keep pointing at the old wording. */
    public function storeNotice(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'version' => ['required', 'string', 'max:20', 'regex:/^[0-9A-Za-z._-]+$/', 'unique:privacy_notice_versions,version'],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'min:50', 'max:20000'],
            'summary' => ['nullable', 'string', 'max:300'],
            'effective_at' => ['required', 'date_format:Y-m-d'],
            'activate' => ['nullable', 'boolean'],
        ]);

        $notice = PrivacyNoticeVersion::create([
            'version' => $data['version'],
            'title' => $data['title'],
            'body' => $data['body'],
            'summary' => $data['summary'] ?? null,
            'effective_at' => $data['effective_at'].' 00:00:00',
            'is_active' => false,
            'created_by' => $request->user()->id,
        ]);

        $activate = $request->boolean('activate') || PrivacyNoticeVersion::where('is_active', true)->doesntExist();

        if ($activate) {
            $notice->activate();
        }

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'privacy_notice_published',
            'details' => ['version' => $notice->version, 'hash' => $notice->content_hash, 'activated' => $activate],
        ]);

        return back()->with('success', 'Privacy notice version '.$notice->version.' saved'.($activate ? ' and is now active.' : '.'));
    }

    public function activateNotice(PrivacyNoticeVersion $notice): RedirectResponse
    {
        $notice->activate();

        AuditLog::create([
            'user_id' => request()->user()->id,
            'action' => 'privacy_notice_activated',
            'details' => ['version' => $notice->version, 'hash' => $notice->content_hash],
        ]);

        return back()->with('success', 'Notice version '.$notice->version.' is now shown to data subjects.');
    }

    public function storeOfficer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:254'],
            'phone' => ['nullable', 'string', 'max:50'],
            'designated_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'activate' => ['nullable', 'boolean'],
        ]);

        $officer = DataProtectionOfficer::create([
            'name' => $data['name'],
            'title' => $data['title'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'designated_at' => $data['designated_at'],
            'notes' => $data['notes'] ?? null,
            'is_active' => false,
            'recorded_by' => $request->user()->id,
        ]);

        if ($request->boolean('activate') || DataProtectionOfficer::where('is_active', true)->doesntExist()) {
            $officer->activate();
        }

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'dpo_designated',
            'details' => ['officer_id' => $officer->id, 'designation' => $officer->title, 'designated_at' => $officer->designated_at->toDateString()],
        ]);

        return back()->with('success', 'Data Protection Officer recorded.');
    }

    /** RA 10173 s.16(c): machine-readable copy of everything held about a resident. */
    public function exportResident(Request $request, Resident $resident): JsonResponse
    {
        $resident->load(['purok', 'household.purok', 'requests.type']);

        $parties = BlotterParty::where('resident_id', $resident->id)->get(['blotter_case_id', 'role', 'name', 'created_at']);
        $caseNumbers = BlotterCase::whereIn('id', $parties->pluck('blotter_case_id'))->pluck('case_number', 'id');
        $consents = ConsentRecord::where('resident_id', $resident->id)->with('notice')->get();
        $dsar = DataSubjectRequest::where('resident_id', $resident->id)->get();

        $payload = [
            'generated_at' => now()->toIso8601String(),
            'basis' => 'Access and portability under RA 10173 s.16(c), prepared by the barangay Data Protection Officer.',
            'resident' => array_merge($resident->only([
                'id', 'first_name', 'middle_name', 'last_name', 'suffix', 'sex', 'date_of_birth',
                'civil_status', 'nationality', 'religion', 'occupation', 'contact_number', 'email',
                'address', 'precinct', 'residency_status', 'residency_since', 'is_household_head',
                'is_registered_voter', 'is_senior_citizen', 'is_pwd', 'is_solo_parent', 'is_4ps',
                'is_indigent', 'sector_notes', 'data_privacy_consent_at', 'consent_source',
            ]), [
                'full_name' => $resident->fullName(),
                'age' => $resident->age(),
                'purok' => $resident->purok?->name,
                'household_number' => $resident->household?->household_number,
            ]),
            'document_requests' => $resident->requests->map(fn (DocumentRequest $record) => [
                'reference' => $record->reference,
                'document_type' => $record->type?->name,
                'status' => $record->status,
                'submitted_at' => $record->created_at?->toIso8601String(),
                'approved_at' => $record->approved_at?->toIso8601String(),
                'released_at' => $record->released_at?->toIso8601String(),
                'details' => $record->personal_data,
            ])->values(),
            'consents' => $consents->map(fn (ConsentRecord $consent) => [
                'notice_version' => $consent->notice?->version,
                'notice_hash' => $consent->notice_hash,
                'lawful_basis' => $consent->lawful_basis,
                'purpose' => $consent->purpose,
                'source' => $consent->source,
                'granted_at' => $consent->granted_at?->toIso8601String(),
                'withdrawn_at' => $consent->withdrawn_at?->toIso8601String(),
            ])->values(),
            'blotter_involvement' => $parties->map(fn ($party) => [
                'case_number' => $caseNumbers[$party->blotter_case_id] ?? null,
                'role' => $party->role,
                'recorded_at' => $party->created_at?->toDateString(),
            ])->values(),
            'data_subject_requests' => $dsar->map(fn (DataSubjectRequest $entry) => [
                'reference' => $entry->reference,
                'type' => $entry->type,
                'status' => $entry->status,
                'completed_at' => $entry->completed_at?->toIso8601String(),
            ])->values(),
        ];

        $log = DataSubjectRequest::create([
            'reference' => 'DSR-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'resident_id' => $resident->id,
            'subject_name' => $resident->fullName(),
            'type' => 'export',
            'status' => 'completed',
            'reason' => 'Subject access / portability request handled at the barangay hall.',
            'outcome' => 'JSON export generated with '.$resident->requests->count().' document request(s) and '.$consents->count().' consent record(s).',
            'handled_by' => $request->user()->id,
            'completed_at' => now(),
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'resident_data_exported',
            'details' => ['resident_id' => $resident->id, 'request_reference' => $log->reference, 'requests' => $resident->requests->count(), 'consents' => $consents->count()],
        ]);

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="ra10173-export-'.$resident->id.'-'.now()->format('Ymd-His').'.json"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /** RA 10173 s.16(e): erasure/blocking, bounded by statutory retention and open cases. */
    public function eraseResident(Request $request, Resident $resident): RedirectResponse
    {
        $data = $request->validate([
            'confirm_name' => ['required', 'string', 'max:200'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        abort_unless(
            mb_strtolower(trim($data['confirm_name'])) === mb_strtolower($resident->fullName()),
            422,
            'Type the resident\'s full name exactly to confirm erasure.',
        );

        $active = DocumentRequest::where('resident_id', $resident->id)
            ->whereIn('status', DocumentRequest::ACTIVE_STATUSES)->count();

        abort_if($active > 0, 422, 'This resident has applications still being processed. Complete or reject them before erasing the registry record.');

        abort_if(
            BlotterParty::where('resident_id', $resident->id)->exists(),
            422,
            'This resident is a party to a blotter case. Erasure must be coordinated with the Lupon and the DPO.',
        );

        $residentId = $resident->id;

        $log = DB::transaction(function () use ($resident, $residentId, $data, $request) {
            $requests = DocumentRequest::where('resident_id', $residentId)->get();

            foreach ($requests as $record) {
                RequestAnonymizer::scrub($record);
                $record->resident_id = null;
                $record->saveQuietly();
            }

            ConsentRecord::where('resident_id', $residentId)->update([
                'resident_id' => null,
                'subject_name' => 'Anonymized data subject',
                'subject_contact' => null,
                'subject_email' => null,
                'notes' => null,
            ]);

            $resident->delete();

            $log = DataSubjectRequest::create([
                'reference' => 'DSR-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
                'resident_id' => null,
                'subject_name' => 'Anonymized data subject',
                'type' => 'erasure',
                'status' => 'completed',
                'reason' => $data['reason'],
                'outcome' => 'Registry record erased; '.$requests->count().' linked request(s) anonymized and consent ledger de-identified.',
                'handled_by' => $request->user()->id,
                'completed_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'resident_data_erased',
                'details' => ['resident_id' => $residentId, 'requests_anonymized' => $requests->count(), 'request_reference' => $log->reference],
            ]);

            return $log;
        });

        return redirect()->route('admin.residents.index')
            ->with('success', 'Registry record erased and linked requests anonymized. Data-subject request '.$log->reference.' recorded.');
    }
}
