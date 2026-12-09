<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BarangaySetting;
use App\Models\BlotterCase;
use App\Models\BlotterParty;
use App\Models\CaseHearing;
use App\Models\Resident;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BlotterController extends Controller
{
    private function residents(): \Illuminate\Support\Collection
    {
        return Resident::query()->orderBy('last_name')->orderBy('first_name')->limit(300)->get();
    }

    private function contactRule(): array
    {
        return ['nullable', 'string', 'max:25', 'regex:/^[0-9+()\-\s]{7,25}$/'];
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'status' => ['nullable', Rule::in(BlotterCase::STATUSES)],
            'from' => 'nullable|date_format:Y-m-d',
            'to' => array_merge(['nullable', 'date_format:Y-m-d'], $request->filled('from') ? ['after_or_equal:from'] : []),
        ]);

        // Party names are encrypted at rest, so find matching parties in PHP and
        // feed their case ids back into the SQL query.
        $partyCaseIds = [];
        if (! empty($filters['q'])) {
            $needle = mb_strtolower($filters['q']);
            $partyCaseIds = BlotterParty::query()
                ->get(['id', 'blotter_case_id', 'name'])
                ->filter(fn (BlotterParty $party) => str_contains(mb_strtolower((string) $party->name), $needle))
                ->pluck('blotter_case_id')
                ->unique()
                ->values()
                ->all();
        }

        $cases = BlotterCase::query()->with(['parties', 'creator'])
            ->when(! empty($filters['q']), function ($query) use ($filters, $partyCaseIds) {
                $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $filters['q']).'%';
                $query->where(function ($inner) use ($term, $partyCaseIds) {
                    $inner->where('case_number', 'like', $term)
                        ->orWhere('subject', 'like', $term);
                    if ($partyCaseIds !== []) {
                        $inner->orWhereIn('id', $partyCaseIds);
                    }
                });
            })
            ->when(! empty($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->when(! empty($filters['from']), fn ($query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn ($query) => $query->whereDate('created_at', '<=', $filters['to']))
            ->latest('id')
            ->paginate(15)->withQueryString();

        return view('staff.blotter.index', [
            'cases' => $cases,
            'filters' => $filters,
            'statuses' => BlotterCase::STATUSES,
            'counts' => [
                'filed' => BlotterCase::where('status', 'filed')->count(),
                'mediation' => BlotterCase::where('status', 'mediation')->count(),
                'settled' => BlotterCase::where('status', 'settled')->count(),
                'dismissed' => BlotterCase::whereIn('status', ['dismissed', 'referred', 'certified_to_court'])->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('staff.blotter.create', ['residents' => $this->residents()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => 'required|string|max:200',
            'complaint_details' => 'required|string|min:10|max:5000',
            'incident_at' => 'nullable|date|before_or_equal:now',
            'incident_location' => 'nullable|string|max:255',
            'complainant_name' => 'required|string|max:200',
            'complainant_resident_id' => 'nullable|integer|exists:residents,id',
            'complainant_address' => 'nullable|string|max:255',
            'complainant_contact' => $this->contactRule(),
            'respondent_name' => 'required|string|max:200',
            'respondent_resident_id' => 'nullable|integer|exists:residents,id',
            'respondent_address' => 'nullable|string|max:255',
            'respondent_contact' => $this->contactRule(),
            'hearing_at' => 'nullable|date',
            'hearing_location' => 'nullable|string|max:150',
            'hearing_purpose' => 'nullable|string|max:200',
        ]);

        $case = DB::transaction(function () use ($data, $request) {
            $case = BlotterCase::create([
                'case_number' => 'KP-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                'subject' => $data['subject'],
                'complaint_details' => $data['complaint_details'],
                'incident_at' => $data['incident_at'] ?? null,
                'incident_location' => $data['incident_location'] ?? null,
                'status' => 'filed',
                'created_by' => $request->user()->id,
            ]);

            $case->parties()->createMany([
                [
                    'role' => 'complainant',
                    'resident_id' => $data['complainant_resident_id'] ?? null,
                    'name' => $data['complainant_name'],
                    'address' => $data['complainant_address'] ?? null,
                    'contact_number' => $data['complainant_contact'] ?? null,
                ],
                [
                    'role' => 'respondent',
                    'resident_id' => $data['respondent_resident_id'] ?? null,
                    'name' => $data['respondent_name'],
                    'address' => $data['respondent_address'] ?? null,
                    'contact_number' => $data['respondent_contact'] ?? null,
                ],
            ]);

            if (! empty($data['hearing_at'])) {
                $case->hearings()->create([
                    'scheduled_at' => $data['hearing_at'],
                    'location' => $data['hearing_location'] ?? null,
                    'purpose' => $data['hearing_purpose'] ?? 'First mediation hearing',
                    'mediator_id' => $request->user()->id,
                    'status' => 'scheduled',
                ]);
            }

            $case->statusLogs()->create([
                'user_id' => $request->user()->id,
                'to_status' => 'filed',
                'note' => 'Complaint docketed by staff.',
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'blotter_case_id' => $case->id,
                'action' => 'blotter_case_created',
                'details' => ['case_number' => $case->case_number],
            ]);

            return $case;
        });

        return redirect()->route('staff.blotter.show', $case)
            ->with('success', 'Case '.$case->case_number.' docketed.');
    }

    public function show(BlotterCase $blotterCase): View
    {
        $blotterCase->load([
            'parties.resident', 'hearings.mediator', 'settlement.recordedBy',
            'statusLogs.user', 'creator',
        ]);

        return view('staff.blotter.show', [
            'case' => $blotterCase,
            'residents' => $this->residents(),
            'transitions' => array_values(array_diff(BlotterCase::TRANSITIONS[$blotterCase->status] ?? [], ['settled'])),
            'partyRoles' => BlotterCase::PARTY_ROLES,
            'hearingStatuses' => CaseHearing::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, BlotterCase $blotterCase): RedirectResponse
    {
        $values = $request->validate([
            'status' => ['required', Rule::in(BlotterCase::STATUSES)],
            'note' => 'nullable|string|max:1000',
        ]);

        if ($values['status'] === 'settled') {
            return back()->withErrors(['status' => 'Record the amicable settlement instead; that closes the case with its terms.']);
        }
        if (in_array($values['status'], ['dismissed', 'referred', 'certified_to_court'], true)
            && empty(trim($values['note'] ?? ''))) {
            return back()->withErrors(['note' => 'A reason is required for this action.'])->withInput();
        }

        DB::transaction(function () use ($blotterCase, $values, $request) {
            $locked = BlotterCase::lockForUpdate()->findOrFail($blotterCase->id);
            abort_unless(in_array($values['status'], BlotterCase::TRANSITIONS[$locked->status] ?? [], true),
                422, 'Invalid case status transition.');
            $old = $locked->status;
            $locked->status = $values['status'];
            $locked->save();
            $locked->statusLogs()->create([
                'user_id' => $request->user()->id,
                'from_status' => $old,
                'to_status' => $locked->status,
                'note' => $values['note'] ?? null,
            ]);
            AuditLog::create([
                'user_id' => $request->user()->id,
                'blotter_case_id' => $locked->id,
                'action' => 'blotter_status_changed',
                'details' => ['from' => $old, 'to' => $locked->status],
            ]);
        });

        return back()->with('success', 'Case status updated.');
    }

    public function storeParty(Request $request, BlotterCase $blotterCase): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(BlotterCase::PARTY_ROLES)],
            'name' => 'required|string|max:200',
            'resident_id' => 'nullable|integer|exists:residents,id',
            'address' => 'nullable|string|max:255',
            'contact_number' => $this->contactRule(),
            'notes' => 'nullable|string|max:500',
        ]);

        $party = $blotterCase->parties()->create($data);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'blotter_case_id' => $blotterCase->id,
            'action' => 'blotter_party_added',
            'details' => ['party_id' => $party->id, 'role' => $party->role],
        ]);

        return back()->with('success', ucfirst($party->role).' added to the case.');
    }

    public function storeHearing(Request $request, BlotterCase $blotterCase): RedirectResponse
    {
        $data = $request->validate([
            'scheduled_at' => 'required|date',
            'location' => 'nullable|string|max:150',
            'purpose' => 'nullable|string|max:200',
            'mediator_id' => 'nullable|integer|exists:users,id',
        ]);

        $hearing = $blotterCase->hearings()->create($data + ['status' => 'scheduled']);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'blotter_case_id' => $blotterCase->id,
            'action' => 'blotter_hearing_scheduled',
            'details' => ['hearing_id' => $hearing->id, 'scheduled_at' => $hearing->scheduled_at?->toIso8601String()],
        ]);

        return back()->with('success', 'Hearing scheduled.');
    }

    public function updateHearing(Request $request, BlotterCase $blotterCase, CaseHearing $hearing): RedirectResponse
    {
        abort_unless($hearing->blotter_case_id === $blotterCase->id, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(CaseHearing::STATUSES)],
            'minutes' => 'nullable|string|max:5000',
        ]);

        $hearing->update($data);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'blotter_case_id' => $blotterCase->id,
            'action' => 'blotter_hearing_updated',
            'details' => ['hearing_id' => $hearing->id, 'status' => $hearing->status],
        ]);

        return back()->with('success', 'Hearing updated.');
    }

    public function storeSettlement(Request $request, BlotterCase $blotterCase): RedirectResponse
    {
        $data = $request->validate([
            'settled_at' => 'required|date',
            'terms' => 'required|string|min:10|max:5000',
        ]);

        DB::transaction(function () use ($blotterCase, $data, $request) {
            $locked = BlotterCase::lockForUpdate()->findOrFail($blotterCase->id);
            abort_unless($locked->isOpen(), 422, 'Only open cases can be settled.');
            abort_if($locked->settlement()->exists(), 422, 'A settlement is already recorded for this case.');

            $locked->settlement()->create([
                'settled_at' => $data['settled_at'],
                'terms' => $data['terms'],
                'recorded_by' => $request->user()->id,
            ]);
            $old = $locked->status;
            $locked->status = 'settled';
            $locked->settled_at = $data['settled_at'];
            $locked->save();
            $locked->statusLogs()->create([
                'user_id' => $request->user()->id,
                'from_status' => $old,
                'to_status' => 'settled',
                'note' => 'Amicable settlement recorded.',
            ]);
            AuditLog::create([
                'user_id' => $request->user()->id,
                'blotter_case_id' => $locked->id,
                'action' => 'blotter_settlement_recorded',
                'details' => ['settled_at' => $locked->settled_at?->toIso8601String()],
            ]);
        });

        return back()->with('success', 'Settlement recorded and the case closed.');
    }

    /** Printable Kasunduan for a case closed by amicable settlement. */
    public function printSettlement(BlotterCase $blotterCase): View
    {
        $blotterCase->load(['parties', 'settlement.recordedBy', 'creator']);
        abort_unless($blotterCase->settlement, 404, 'This case has no recorded settlement.');

        AuditLog::create([
            'user_id' => request()->user()->id,
            'blotter_case_id' => $blotterCase->id,
            'action' => 'blotter_settlement_printed',
            'details' => ['settled_at' => $blotterCase->settlement->settled_at?->toDateString()],
        ]);

        return view('staff.blotter.settlement-print', [
            'case' => $blotterCase,
            'barangay' => BarangaySetting::current(),
        ]);
    }

    /** Printable notice of hearing for the case's next or most recent hearing. */
    public function printHearingNotice(BlotterCase $blotterCase): View
    {
        $blotterCase->load(['parties', 'hearings.mediator', 'creator']);

        $hearing = $blotterCase->nextHearing()
            ?? $blotterCase->hearings->sortByDesc('scheduled_at')->first();

        abort_unless($hearing, 404, 'This case has no scheduled hearing.');

        AuditLog::create([
            'user_id' => request()->user()->id,
            'blotter_case_id' => $blotterCase->id,
            'action' => 'blotter_hearing_notice_printed',
            'details' => ['hearing_id' => $hearing->id, 'scheduled_at' => $hearing->scheduled_at?->toIso8601String()],
        ]);

        return view('staff.blotter.hearing-notice', [
            'case' => $blotterCase,
            'hearing' => $hearing,
            'barangay' => BarangaySetting::current(),
        ]);
    }

    public function summons(BlotterCase $blotterCase, BlotterParty $party): View
    {
        abort_unless($party->blotter_case_id === $blotterCase->id, 404);
        abort_unless(in_array($party->role, ['complainant', 'respondent', 'witness'], true), 404);

        $blotterCase->load('hearings');
        $hearing = $blotterCase->nextHearing();

        AuditLog::create([
            'user_id' => request()->user()->id,
            'blotter_case_id' => $blotterCase->id,
            'action' => 'blotter_summons_printed',
            'details' => ['party_id' => $party->id, 'role' => $party->role],
        ]);

        return view('staff.blotter.summons', [
            'case' => $blotterCase,
            'party' => $party,
            'hearing' => $hearing,
            'barangay' => BarangaySetting::current(),
        ]);
    }
}
