@extends('layouts.staff')
@section('title','File a case')
@section('content')
<a class="backlink" href="{{ route('staff.blotter.index') }}">← Blotter &amp; cases</a>
<div class="section-heading"><div><span class="eyebrow">KATARUNGANG PAMBARANGAY</span><h1>File a blotter case</h1><p>Record the complaint, the parties involved and an optional first mediation hearing.</p></div></div>
<form method="POST" action="{{ route('staff.blotter.store') }}">@csrf
<div class="two-column">
<section class="card panel">
<h2>Complaint</h2>
<label class="form-full">Subject<input name="subject" value="{{ old('subject') }}" required maxlength="200" placeholder="e.g. Noise complaint at Purok 2"></label>
<label class="form-full">Complaint details<textarea name="complaint_details" rows="6" required minlength="10" maxlength="5000" placeholder="Narrative of the incident as reported by the complainant.">{{ old('complaint_details') }}</textarea></label>
<label class="form-full">Date and time of incident<input type="datetime-local" name="incident_at" value="{{ old('incident_at') }}"></label>
<label class="form-full">Place of incident<input name="incident_location" value="{{ old('incident_location') }}" maxlength="255"></label>
</section>
<section class="card panel">
<h2>First mediation hearing (optional)</h2>
<label class="form-full">Schedule<input type="datetime-local" name="hearing_at" value="{{ old('hearing_at') }}"></label>
<label class="form-full">Venue<input name="hearing_location" value="{{ old('hearing_location', 'Barangay Hall') }}" maxlength="150"></label>
<label class="form-full">Purpose<input name="hearing_purpose" value="{{ old('hearing_purpose', 'First mediation hearing') }}" maxlength="200"></label>
<div class="notice notice-warn">Under the Katarungang Pambarangay Law, the Lupon conducts mediation before a dispute may be certified to court.</div>
</section>
</div>
<div class="two-column">
<section class="card panel">
<h2>Complainant</h2>
<label class="form-full">Name<input name="complainant_name" value="{{ old('complainant_name') }}" required maxlength="200"></label>
<label class="form-full">Registry record (optional)<select name="complainant_resident_id"><option value="">Not linked</option>@foreach($residents as $resident)<option value="{{ $resident->id }}" @selected((string) old('complainant_resident_id') === (string) $resident->id)>{{ $resident->fullName() }}@if($resident->purok) · {{ $resident->purok->name }}@endif</option>@endforeach</select></label>
<label class="form-full">Address<input name="complainant_address" value="{{ old('complainant_address') }}" maxlength="255"></label>
<label class="form-full">Contact number<input name="complainant_contact" value="{{ old('complainant_contact') }}" maxlength="25"></label>
</section>
<section class="card panel">
<h2>Respondent</h2>
<label class="form-full">Name<input name="respondent_name" value="{{ old('respondent_name') }}" required maxlength="200"></label>
<label class="form-full">Registry record (optional)<select name="respondent_resident_id"><option value="">Not linked</option>@foreach($residents as $resident)<option value="{{ $resident->id }}" @selected((string) old('respondent_resident_id') === (string) $resident->id)>{{ $resident->fullName() }}@if($resident->purok) · {{ $resident->purok->name }}@endif</option>@endforeach</select></label>
<label class="form-full">Address<input name="respondent_address" value="{{ old('respondent_address') }}" maxlength="255"></label>
<label class="form-full">Contact number<input name="respondent_contact" value="{{ old('respondent_contact') }}" maxlength="25"></label>
</section>
</div>
<div class="action-buttons"><button class="btn btn-primary" type="submit">Docket case</button><a class="btn btn-outline" href="{{ route('staff.blotter.index') }}">Cancel</a></div>
</form>
@endsection
