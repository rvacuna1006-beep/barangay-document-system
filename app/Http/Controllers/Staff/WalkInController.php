<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\Resident;
use App\Support\ConsentRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WalkInController extends Controller
{
    public function create(Request $request): View
    {
        $search = trim((string) $request->query('resident_q', ''));

        $types = DocumentType::where('is_active', true)->orderBy('sort_order')->get();

        return view('staff.walk-in', [
            'types' => $types,
            'selectedTypeId' => old('document_type_id', $types->first()?->id),
            'residents' => Resident::query()->search($search)->orderBy('last_name')->limit(50)->get(),
            'residentSearch' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'document_type_id' => ['required', 'integer', Rule::exists('document_types', 'id')->where('is_active', true)],
            'resident_id' => ['nullable', 'integer', 'exists:residents,id'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'suffix' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'civil_status' => ['required', Rule::in(Resident::CIVIL_STATUSES)],
            'nationality' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'min:10', 'max:400'],
            'purpose' => ['required', 'string', 'min:3', 'max:300'],
            'contact_number' => ['nullable', 'string', 'max:25', 'regex:'.Resident::CONTACT_REGEX],
            'identity_verified' => ['required', 'accepted'],
        ]);

        $type = DocumentType::findOrFail($data['document_type_id']);
        $extra = $this->validatedExtra($request, $type);

        [$record, $token] = DB::transaction(function () use ($request, $data, $type, $extra) {
            $token = Str::random(48);
            $personal = collect($data)->except(['document_type_id', 'resident_id', 'identity_verified'])->all();
            if ($extra) {
                $personal['extra'] = $extra;
            }

            $record = DocumentRequest::create([
                'reference' => 'BRG-'.now()->format('ymd').'-'.strtoupper(Str::random(10)),
                'tracking_token_hash' => hash('sha256', $token),
                'tracking_token' => $token,
                'document_type_id' => $type->id,
                'resident_id' => $data['resident_id'] ?? null,
                'source' => 'walk_in',
                'personal_data' => $personal,
                'privacy_accepted_at' => now(),
                'status' => 'pending',
            ]);

            $record->statusLogs()->create([
                'user_id' => $request->user()->id,
                'to_status' => 'pending',
                'note' => 'Walk-in application encoded by staff; identity checked at the counter.',
            ]);

            ConsentRecorder::record([
                'subject_name' => $record->applicantName(),
                'subject_contact' => $personal['contact_number'] ?? null,
                'resident_id' => $record->resident_id,
                'document_request_id' => $record->id,
                'purpose' => 'Walk-in application for '.$type->name,
                'source' => 'walk_in',
                'recorded_by' => $request->user()->id,
            ]);

            AuditLog::create([
                'user_id' => $request->user()->id,
                'document_request_id' => $record->id,
                'action' => 'walk_in_request_created',
                'details' => ['resident_id' => $record->resident_id, 'document_type' => $type->slug],
            ]);

            return [$record, $token];
        });

        return redirect()->route('staff.requests.show', $record)
            ->with('success', 'Walk-in application encoded as '.$record->reference.'.')
            ->with('walk_in_tracking_url', route('public.status', ['reference' => $record->reference, 'token' => $token]));
    }

    /**
     * Validate only the extra fields the selected service defines, using the same
     * rules as online intake, and keep nothing the service does not ask for.
     *
     * @return array<string, string>
     */
    private function validatedExtra(Request $request, DocumentType $type): array
    {
        $rules = [];

        foreach ($type->extra_fields ?? [] as $field) {
            $key = (string) ($field['key'] ?? '');
            if (! preg_match('/^[a-z_]{1,40}$/', $key)) {
                continue;
            }

            $rules['extra.'.$key] = DocumentType::EXTRA_FIELD_RULES[$key]
                ?? (! empty($field['required'])
                    ? ['required', 'string', 'max:200']
                    : ['nullable', 'string', 'max:200']);
        }

        if ($rules === []) {
            return [];
        }

        $validated = $request->validate($rules)['extra'] ?? [];

        return array_filter($validated, fn ($value) => $value !== null && $value !== '');
    }
}
