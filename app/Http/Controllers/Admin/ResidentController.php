<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Household;
use App\Models\Purok;
use App\Models\Resident;
use App\Support\ConsentRecorder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ResidentController extends Controller
{
    private function rules(bool $requireConsent): array
    {
        $rules = [
            'first_name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'suffix' => 'nullable|string|max:30',
            'sex' => ['required', Rule::in(Resident::SEXES)],
            'date_of_birth' => 'required|date_format:Y-m-d|before_or_equal:today',
            'civil_status' => ['required', Rule::in(Resident::CIVIL_STATUSES)],
            'nationality' => 'required|string|max:80',
            'religion' => 'nullable|string|max:80',
            'occupation' => 'nullable|string|max:120',
            'contact_number' => ['nullable', 'string', 'max:25', 'regex:'.Resident::CONTACT_REGEX],
            'email' => 'nullable|email|max:254',
            'address' => 'nullable|string|max:400',
            'purok_id' => 'nullable|integer|exists:puroks,id',
            'household_id' => 'nullable|integer|exists:households,id',
            'precinct' => 'nullable|string|max:50',
            'residency_status' => ['required', Rule::in(Resident::RESIDENCY_STATUSES)],
            'residency_since' => 'nullable|date_format:Y-m-d|before_or_equal:today|after_or_equal:date_of_birth',
            'sector_notes' => 'nullable|string|max:1000',
        ];

        if ($requireConsent) {
            $rules['data_privacy_consent'] = 'required|accepted';
        }

        return $rules;
    }

    /** Checkbox flags are absent from the payload when unchecked. */
    private function withFlags(Request $request, array $data): array
    {
        unset($data['data_privacy_consent']);
        foreach (array_merge(['is_household_head', 'is_registered_voter'], array_keys(Resident::SECTOR_FLAGS)) as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        return $data;
    }

    private function puroks(): Collection
    {
        return Purok::withCount('residents')->orderBy('sort_order')->orderBy('name')->get();
    }

    private function households(): Collection
    {
        return Household::with('purok')->orderBy('household_number')->get();
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'purok' => 'nullable|integer|exists:puroks,id',
            'sector' => ['nullable', Rule::in(array_keys(Resident::SECTORS))],
            'status' => ['nullable', Rule::in(Resident::RESIDENCY_STATUSES)],
        ]);

        $residents = Resident::query()->with(['purok', 'household'])
            ->search($filters['q'] ?? null)
            ->when(! empty($filters['purok']), fn ($query) => $query->where('purok_id', $filters['purok']))
            ->when(! empty($filters['sector']), fn ($query) => $query->where(Resident::SECTOR_COLUMNS[$filters['sector']], true))
            ->when(! empty($filters['status']), fn ($query) => $query->where('residency_status', $filters['status']))
            ->orderBy('last_name')->orderBy('first_name')
            ->paginate(20)->withQueryString();

        return view('admin.residents.index', [
            'puroks' => $this->puroks(),
            'residents' => $residents,
            'filters' => $filters,
            'sectors' => Resident::SECTORS,
            'statuses' => Resident::RESIDENCY_STATUSES,
            'totals' => [
                'all' => Resident::count(),
                'households' => Household::count(),
                'seniors' => Resident::where('is_senior_citizen', true)->count(),
                'pwd' => Resident::where('is_pwd', true)->count(),
                'solo' => Resident::where('is_solo_parent', true)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.residents.create', [
            'puroks' => $this->puroks(),
            'households' => $this->households(),
        ]);
    }

    /** Same first and last name plus birth date, ignoring case and surrounding spaces. */
    private function findDuplicate(array $data): ?Resident
    {
        // Birth dates are encrypted, so compare them after decrypting the name
        // candidates rather than filtering the date in SQL.
        $candidates = Resident::query()
            ->whereRaw('lower(trim(first_name)) = ?', [mb_strtolower(trim($data['first_name']))])
            ->whereRaw('lower(trim(last_name)) = ?', [mb_strtolower(trim($data['last_name']))])
            ->get();

        return $candidates->first(
            fn (Resident $resident) => $resident->date_of_birth?->toDateString() === $data['date_of_birth'],
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->withFlags($request, $request->validate($this->rules(true)));

        // Never silently create a second profile: show the existing record instead.
        if ($existing = $this->findDuplicate($data)) {
            return back()->withInput()
                ->with('duplicate_resident_id', $existing->id)
                ->with('duplicate_resident_name', $existing->fullName());
        }

        $data['data_privacy_consent_at'] = now();
        $data['consent_source'] = 'walk_in'; // Encoded by staff at the barangay hall.

        $resident = Resident::create($data);

        ConsentRecorder::record([
            'subject_name' => $resident->fullName(),
            'subject_contact' => $resident->contact_number,
            'subject_email' => $resident->email,
            'resident_id' => $resident->id,
            'purpose' => 'Resident registry record',
            'source' => 'registry',
            'recorded_by' => $request->user()->id,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'resident_created',
            'details' => ['resident_id' => $resident->id, 'purok_id' => $resident->purok_id, 'sectors' => $resident->sectorKeys()],
        ]);

        return redirect()->route('admin.residents.show', $resident)
            ->with('success', 'Resident added to the registry.');
    }

    public function show(Resident $resident): View
    {
        $resident->load(['purok', 'household.purok', 'requests.type']);

        return view('admin.residents.show', [
            'resident' => $resident,
            'puroks' => $this->puroks(),
            'households' => $this->households(),
            'dsarRequests' => \App\Models\DataSubjectRequest::where('resident_id', $resident->id)->latest('id')->limit(10)->get(),
            'privacyOfficer' => \App\Models\DataProtectionOfficer::current(),
        ]);
    }

    public function update(Request $request, Resident $resident): RedirectResponse
    {
        $data = $this->withFlags($request, $request->validate($this->rules(false)));
        $resident->update($data);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'resident_updated',
            'details' => [
                'resident_id' => $resident->id,
                'fields' => array_values(array_diff(array_keys($resident->getChanges()), ['updated_at'])),
            ],
        ]);

        return redirect()->route('admin.residents.show', $resident)
            ->with('success', 'Resident record updated.');
    }
}
