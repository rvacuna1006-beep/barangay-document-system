<?php

namespace App\Http\Controllers;

use App\Models\BarangaySetting;
use App\Support\ConsentRecorder;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PublicDocumentController extends Controller
{
    public function index(): View
    {
        return view('public.index', [
            'types' => DocumentType::where('is_active', true)->orderBy('sort_order')->get(),
            'barangay' => BarangaySetting::current(),
        ]);
    }

    public function form(Request $request, DocumentType $type): Response
    {
        $this->assertAvailable($type);

        return $this->privatePage('public.form', [
            'type' => $type,
            'barangay' => BarangaySetting::current(),
            'draft' => $this->readDraft($request, $type) ?? [],
        ]);
    }

    /** Stage 1: validate the applicant's answers; DO NOT write a document request yet. */
    public function saveForReview(Request $request, DocumentType $type): RedirectResponse
    {
        $this->assertAvailable($type);
        $validated = $request->validate($this->applicationRules($type));

        // Session backends can store plaintext. Encrypt the temporary draft as well.
        $request->session()->put($this->draftKey($type), [
            'timestamp' => now()->timestamp,
            'encrypted' => Crypt::encryptString(json_encode($validated, JSON_THROW_ON_ERROR)),
        ]);

        return redirect()->route('public.review', $type);
    }

    /** Stage 2: review saved answers (no query-string PII, no database insert). */
    public function review(Request $request, DocumentType $type): Response|RedirectResponse
    {
        $this->assertAvailable($type);
        $draft = $this->readDraft($request, $type);
        if ($draft === null) {
            return redirect()->route('public.form', $type)
                ->withErrors(['application' => 'Your review session has expired. Please fill in the form again.']);
        }

        return $this->privatePage('public.review', [
            'type' => $type,
            'barangay' => BarangaySetting::current(),
            'draft' => $draft,
            'age' => $this->ageOf($draft['date_of_birth']),
        ]);
    }

    /** Stage 3: submit only a previously validated, session-bound draft. */
    public function submit(Request $request, DocumentType $type): RedirectResponse
    {
        $this->assertAvailable($type);
        $request->validate(['confirm_details' => ['required', 'accepted']]);
        $draft = $this->readDraft($request, $type);
        if ($draft === null) {
            return redirect()->route('public.form', $type)
                ->withErrors(['application' => 'The review session expired. Your request was not submitted.']);
        }

        // Validate again before persistence, rather than trusting any client data.
        $validated = validator($draft, $this->applicationRules($type))->validate();
        $token = Str::random(48);
        $record = DB::transaction(function () use ($validated, $type, $token) {
            $reference = 'BRG-'.now()->format('ymd').'-'.strtoupper(Str::random(10));
            $record = DocumentRequest::create([
                'reference' => $reference,
                'tracking_token_hash' => hash('sha256', $token),
                'tracking_token' => $token,
                'document_type_id' => $type->id,
                'personal_data' => collect($validated)->except('privacy_consent')->all(),
                'privacy_accepted_at' => now(),
            ]);
            $record->statusLogs()->create(['to_status' => 'pending', 'note' => 'Submitted by applicant after review']);

            ConsentRecorder::record([
                'subject_name' => trim(($validated['first_name'] ?? '').' '.($validated['last_name'] ?? '')),
                'subject_contact' => $validated['contact_number'] ?? null,
                'document_request_id' => $record->id,
                'purpose' => 'Application for '.$type->name,
                'source' => 'online',
            ]);

            return $record;
        });

        $request->session()->forget($this->draftKey($type));

        return redirect()->route('public.status', [
            'reference' => $record->reference,
            'token' => $token,
        ])->with('submitted', true);
    }

    private function applicationRules(DocumentType $type): array
    {
        $rules = [
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'suffix' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            // "Status" on this form means civil status; it is NOT the application status.
            'civil_status' => ['required', Rule::in(['Single','Married','Widowed','Separated','Other'])],
            'nationality' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'min:10', 'max:400'],
            'purpose' => ['required', 'string', 'min:3', 'max:300'],
            // Optional for this short clearance form; staff can follow up during claiming.
            'contact_number' => ['nullable', 'string', 'max:25', 'regex:/^[0-9+()\-\s]{7,25}$/'],
            'privacy_consent' => ['required', 'accepted'],
        ];

        // Per-service extra fields use the rules shared with walk-in encoding.
        foreach ($type->extra_fields ?? [] as $field) {
            $key = $field['key'] ?? '';
            if (!preg_match('/^[a-z_]{1,40}$/', $key) || array_key_exists($key, $rules)) continue;
            if (isset(DocumentType::EXTRA_FIELD_RULES[$key])) {
                $rules['extra.'.$key] = DocumentType::EXTRA_FIELD_RULES[$key];
            } else {
                $rules['extra.'.$key] = (!empty($field['required']) ? 'required' : 'nullable').'|string|max:200';
            }
        }

        return $rules;
    }

    private function ageOf(string $birthDate): int
    {
        return (int) \Carbon\CarbonImmutable::parse($birthDate)->diffInYears(today());
    }

    private function draftKey(DocumentType $type): string
    {
        return 'barangay_request_draft.'.$type->slug;
    }

    private function readDraft(Request $request, DocumentType $type): ?array
    {
        $key = $this->draftKey($type);
        $entry = $request->session()->get($key);
        if (!is_array($entry) || !is_string($entry['encrypted'] ?? null)
            || !is_numeric($entry['timestamp'] ?? null)
            || (now()->timestamp - (int) $entry['timestamp']) > 1800) {
            $request->session()->forget($key);
            return null;
        }
        try {
            $data = json_decode(Crypt::decryptString($entry['encrypted']), true, 512, JSON_THROW_ON_ERROR);
            return is_array($data) ? $data : null;
        } catch (DecryptException|\JsonException $error) {
            $request->session()->forget($key);
            return null;
        }
    }

    private function privatePage(string $view, array $data): Response
    {
        return response()->view($view, $data)->withHeaders([
            'Cache-Control' => 'private, no-store, max-age=0',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    private function assertAvailable(DocumentType $type): void
    {
        abort_unless($type->is_active, 404);
        $setting = BarangaySetting::current();
        abort_if($setting->name === 'Barangay Name Not Configured'
            || !$setting->accepting_requests
            || !$setting->privacy_notice
            || !$setting->signatory_name, 503,
            'Online applications are currently closed. A barangay administrator must configure and enable this service.');
    }

    /** The private tracking token, not an applicant account, authorizes corrections. */
    private function correctableRequest(string $reference, string $token): DocumentRequest
    {
        $record = DocumentRequest::with('type')->where('reference', strtoupper($reference))->firstOrFail();
        abort_unless(strlen($token) === 48 && hash_equals($record->tracking_token_hash, hash('sha256', $token)), 404);
        abort_unless($record->status === 'needs_correction', 409, 'This request no longer accepts corrections.');
        $this->assertAvailable($record->type);
        return $record;
    }

    private function correctionKey(DocumentRequest $record): string
    {
        return 'barangay_correction_draft.'.$record->id;
    }

    private function correctionDraft(Request $request, DocumentRequest $record): ?array
    {
        $key = $this->correctionKey($record);
        $stored = $request->session()->get($key);
        if (!is_array($stored) || !is_numeric($stored['timestamp'] ?? null)
            || now()->timestamp - (int)$stored['timestamp'] > 1800
            || !is_string($stored['encrypted'] ?? null)) {
            $request->session()->forget($key);
            return null;
        }
        try {
            $decoded = json_decode(Crypt::decryptString($stored['encrypted']), true, 512, JSON_THROW_ON_ERROR);
            return is_array($decoded) ? $decoded : null;
        } catch (DecryptException|\JsonException $exception) {
            $request->session()->forget($key);
            return null;
        }
    }

    public function correctionForm(Request $request, string $reference, string $token): Response
    {
        $record = $this->correctableRequest($reference, $token);
        $draft = $this->correctionDraft($request, $record)
            ?? $record->personal_data;
        return $this->privatePage('public.form', [
            'type'=>$record->type, 'barangay'=>BarangaySetting::current(),
            'draft'=>$draft, 'correction'=>$record, 'trackingToken'=>$token,
        ]);
    }

    public function correctionSaveForReview(Request $request, string $reference, string $token): RedirectResponse
    {
        $record = $this->correctableRequest($reference, $token);
        $data = $request->validate($this->applicationRules($record->type));
        $request->session()->put($this->correctionKey($record), [
            'timestamp' => now()->timestamp,
            'encrypted' => Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)),
        ]);
        return redirect()->route('public.correction.review', compact('reference', 'token'));
    }

    public function correctionReview(Request $request, string $reference, string $token): Response|RedirectResponse
    {
        $record = $this->correctableRequest($reference, $token);
        $draft = $this->correctionDraft($request, $record);
        if ($draft === null) {
            return redirect()->route('public.correction.form', compact('reference', 'token'))
                ->withErrors(['application' => 'Your corrections expired. Please review the form again.']);
        }
        return $this->privatePage('public.review', [
            'type'=>$record->type, 'barangay'=>BarangaySetting::current(),
            'draft'=>$draft, 'age'=>$this->ageOf($draft['date_of_birth']),
            'correction'=>$record, 'trackingToken'=>$token,
        ]);
    }

    public function correctionSubmit(Request $request, string $reference, string $token): RedirectResponse
    {
        $record = $this->correctableRequest($reference, $token);
        $request->validate(['confirm_details' => ['required', 'accepted']]);
        $draft = $this->correctionDraft($request, $record);
        if ($draft === null) {
            return redirect()->route('public.correction.form', compact('reference', 'token'))
                ->withErrors(['application' => 'Your corrections expired; no changes were saved.']);
        }
        $validated = validator($draft, $this->applicationRules($record->type))->validate();
        DB::transaction(function () use ($record, $validated, $token) {
            $locked = DocumentRequest::lockForUpdate()->findOrFail($record->id);
            abort_unless($locked->status === 'needs_correction'
                && hash_equals($locked->tracking_token_hash, hash('sha256', $token)), 409);
            $locked->personal_data = collect($validated)->except('privacy_consent')->all();
            $locked->privacy_accepted_at = now();
            $locked->status = 'pending';
            $locked->revision_count = $locked->revision_count + 1;
            $locked->reviewed_by = null;
            $locked->staff_note = null;
            $locked->save();
            $locked->statusLogs()->create([
                'from_status'=>'needs_correction', 'to_status'=>'pending',
                'note'=>'Applicant resubmitted corrected information (revision '.$locked->revision_count.').',
            ]);
            \App\Models\AuditLog::create([
                'document_request_id'=>$locked->id, 'action'=>'applicant_correction_submitted',
                'details'=>['revision_count'=>$locked->revision_count],
            ]);
        });
        $request->session()->forget($this->correctionKey($record));
        return redirect()->route('public.status', compact('reference', 'token'))
            ->with('correction_submitted', true);
    }

    public function trackingForm(): View
    {
        return view('public.track', ['barangay' => BarangaySetting::current()]);
    }

    public function trackingLookup(Request $request): RedirectResponse
    {
        $values = $request->validate([
            'reference' => 'required|string|max:40',
            'tracking_code' => 'required|string|size:48',
        ]);
        return redirect()->route('public.status', [
            'reference' => strtoupper(trim($values['reference'])),
            'token' => $values['tracking_code'],
        ]);
    }

    public function status(string $reference, string $token): Response
    {
        $record = DocumentRequest::with('type')->where('reference', $reference)->firstOrFail();
        abort_unless(hash_equals($record->tracking_token_hash, hash('sha256', $token)), 404);
        return $this->privatePage('public.status', [
            'documentRequest' => $record,
            'correctionNote' => $record->status === 'needs_correction' ? $record->statusLogs()->where('to_status', 'needs_correction')->latest('id')->value('note') : null,
            'token' => $token,
            'barangay' => BarangaySetting::current(),
        ]);
    }
}
