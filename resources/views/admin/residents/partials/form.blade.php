@php($resident = $resident ?? null)
@php($requireConsent = $requireConsent ?? false)
<div class="two-column">
<section class="card panel">
<h2>Personal information</h2>
<label class="form-full">First name<input name="first_name" value="{{ old('first_name', $resident?->first_name) }}" required maxlength="100"></label>
<label class="form-full">Middle name<input name="middle_name" value="{{ old('middle_name', $resident?->middle_name) }}" maxlength="100"></label>
<label class="form-full">Last name<input name="last_name" value="{{ old('last_name', $resident?->last_name) }}" required maxlength="100"></label>
<label class="form-full">Suffix<input name="suffix" value="{{ old('suffix', $resident?->suffix) }}" maxlength="30"></label>
<label class="form-full">Sex<select name="sex" required><option value="">Select</option>@foreach(\App\Models\Resident::SEXES as $sex)<option value="{{ $sex }}" @selected(old('sex', $resident?->sex) === $sex)>{{ ucfirst($sex) }}</option>@endforeach</select></label>
<label class="form-full">Date of birth<input type="date" name="date_of_birth" value="{{ old('date_of_birth', $resident?->date_of_birth?->toDateString()) }}" required></label>
<label class="form-full">Civil status<select name="civil_status" required>@foreach(\App\Models\Resident::CIVIL_STATUSES as $status)<option value="{{ $status }}" @selected(old('civil_status', $resident?->civil_status) === $status)>{{ $status }}</option>@endforeach</select></label>
<label class="form-full">Nationality<input name="nationality" value="{{ old('nationality', $resident?->nationality ?? 'Filipino') }}" required maxlength="80"></label>
<label class="form-full">Occupation<input name="occupation" value="{{ old('occupation', $resident?->occupation) }}" maxlength="120"></label>
<label class="form-full">Religion<input name="religion" value="{{ old('religion', $resident?->religion) }}" maxlength="80"></label>
<label class="form-full">Contact number<input name="contact_number" value="{{ old('contact_number', $resident?->contact_number) }}" maxlength="25" placeholder="09xxxxxxxxx"></label>
<label class="form-full">Email<input type="email" name="email" value="{{ old('email', $resident?->email) }}" maxlength="254"></label>
</section>
<section class="card panel">
<h2>Address &amp; household</h2>
<label class="form-full">Purok / Sitio<select name="purok_id"><option value="">Not recorded</option>@foreach($puroks as $purok)<option value="{{ $purok->id }}" @selected((string) old('purok_id', $resident?->purok_id) === (string) $purok->id)>{{ $purok->name }}</option>@endforeach</select></label>
<label class="form-full">Household<select name="household_id"><option value="">Not linked</option>@foreach($households as $household)<option value="{{ $household->id }}" @selected((string) old('household_id', $resident?->household_id) === (string) $household->id)>{{ $household->label() }}</option>@endforeach</select></label>
<label class="form-full">Household address<input name="address" value="{{ old('address', $resident?->address) }}" maxlength="400" placeholder="House no., street, purok"></label>
<label class="check-row"><input type="checkbox" name="is_household_head" value="1" @checked(old('is_household_head', $resident?->is_household_head))><span>Household head</span></label>
<h2>Voter &amp; sector tags</h2>
<label class="check-row"><input type="checkbox" name="is_registered_voter" value="1" @checked(old('is_registered_voter', $resident?->is_registered_voter))><span>Registered voter</span></label>
<label class="form-full">Voter precinct<input name="precinct" value="{{ old('precinct', $resident?->precinct) }}" maxlength="50"></label>
@foreach(\App\Models\Resident::SECTOR_FLAGS as $field => $label)
<label class="check-row"><input type="checkbox" name="{{ $field }}" value="1" @checked(old($field, $resident?->{$field}))><span>{{ $label }}</span></label>
@endforeach
<label class="form-full">Resident since<input type="date" name="residency_since" value="{{ old('residency_since', $resident?->residency_since?->toDateString()) }}" max="{{ now()->toDateString() }}"><small class="muted">Start of continuous residency, used for tenure certificates.</small></label>
<label class="form-full">Residency status<select name="residency_status">@foreach(\App\Models\Resident::RESIDENCY_STATUSES as $status)<option value="{{ $status }}" @selected(old('residency_status', $resident?->residency_status ?? 'active') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
<label class="form-full">Sector / case notes<textarea name="sector_notes" rows="3" maxlength="1000" placeholder="Avoid sensitive medical details; record only what is needed.">{{ old('sector_notes', $resident?->sector_notes) }}</textarea></label>
@if($requireConsent)
<div class="notice notice-warn"><strong>Data privacy consent (RA 10173).</strong> Confirm the resident was shown the barangay privacy notice and gave explicit consent before their details are recorded.</div>
<label class="check-row"><input type="checkbox" name="data_privacy_consent" value="1" @checked(old('data_privacy_consent'))><span>Resident gave explicit consent, and the information recorded is accurate and necessary.</span></label>
@else
<p class="muted">Privacy consent recorded {{ $resident?->data_privacy_consent_at?->format('M j, Y g:i A') ?? 'not recorded' }}.</p>
@endif
</section>
</div>
