@extends('layouts.public')
@section('title', 'Apply for '.$type->name)
@section('content')
<div class="narrow">
    <a class="backlink" href="{{ isset($correction) ? route('public.status', ['reference'=>$correction->reference, 'token'=>$trackingToken]) : route('home', [], false) }}">← {{ isset($correction) ? 'Back to request status' : 'Back to services' }}</a>
    <div class="page-heading">
        <span class="eyebrow">{{ isset($correction) ? 'CORRECT APPLICATION • STEP 1 OF 2' : 'BARANGAY DOCUMENT REQUEST • STEP 1 OF 3' }}</span>
        <h1>{{ isset($correction) ? "Correct" : "Apply for" }} {{ $type->name }}</h1>
        <p>{{ isset($correction) ? 'Update the details requested by the barangay. Review your changes before resubmitting.' : 'Fill in your information, then review all details before final submission.' }}</p>
    </div>
    <ol class="application-steps" aria-label="Application progress">
        <li class="active" aria-current="step">1 · {{ isset($correction) ? "Correct" : "Fill out" }}</li><li>2 · Review</li><li>3 · Submit</li>
    </ol>
    @if(isset($correction))
        <div class="notice notice-warn"><strong>Correction requested by staff.</strong> Only submit the requested changes. Your tracking reference stays the same, and your request returns to Pending for re-review.</div>
    @endif
    @if(!$type->is_printable)
        <div class="notice notice-warn"><strong>Information intake only.</strong> This form does not issue an official Community Tax Certificate. Authorized treasury procedures still apply.</div>
    @endif
    @if($errors->any())
        <div class="notice notice-error" role="alert"><strong>Please correct the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form class="card application-card" method="POST" action="{{ isset($correction) ? route('public.correction.review.store', ['reference'=>$correction->reference,'token'=>$trackingToken]) : route('public.review.store', $type) }}">
        @csrf
        <div class="form-section-title"><span class="step-dot">1</span><div><h3>Personal information</h3><p>Use your legal name as shown on your identification.</p></div></div>
        <div class="form-grid">
            <label>First Name <b>*</b><input name="first_name" maxlength="100" autocomplete="given-name" value="{{ old('first_name', $draft['first_name'] ?? '') }}" required></label>
            <label>Middle Name (optional)<input name="middle_name" maxlength="100" autocomplete="additional-name" value="{{ old('middle_name', $draft['middle_name'] ?? '') }}"></label>
            <label>Last Name <b>*</b><input name="last_name" maxlength="100" autocomplete="family-name" value="{{ old('last_name', $draft['last_name'] ?? '') }}" required></label>
            <label>Suffix (optional)<input name="suffix" maxlength="30" placeholder="Jr., Sr., III" value="{{ old('suffix', $draft['suffix'] ?? '') }}"></label>
            <label>Date of Birth <b>*</b><input id="clearance-dob" type="date" name="date_of_birth" max="{{ today()->toDateString() }}" value="{{ old('date_of_birth', $draft['date_of_birth'] ?? '') }}" required></label>
            <label>Age (automatic)<input id="clearance-age" type="text" value="" placeholder="Calculated from birth date" readonly aria-live="polite"><small class="field-help">Calculated automatically; not manually editable.</small></label>
            <label>Status / Civil Status <b>*</b>
                <select name="civil_status" required>
                    <option value="">Select civil status</option>
                    @foreach(['Single', 'Married', 'Widowed', 'Separated', 'Other'] as $item)
                        <option value="{{ $item }}" @selected(old('civil_status', $draft['civil_status'] ?? '') === $item)>{{ $item }}</option>
                    @endforeach
                </select>
            </label>
            <label>Nationality <b>*</b><input name="nationality" maxlength="80" placeholder="e.g., Filipino" value="{{ old('nationality', $draft['nationality'] ?? '') }}" required></label>
        </div>
        <label class="form-full">Complete Residential Address <b>*</b><textarea name="address" rows="3" minlength="10" maxlength="400" required placeholder="House/Lot No., Street, Purok, Barangay, City/Municipality">{{ old('address', $draft['address'] ?? '') }}</textarea></label>
        <label class="form-full">Contact Number (optional)<input name="contact_number" type="tel" maxlength="25" value="{{ old('contact_number', $draft['contact_number'] ?? '') }}" placeholder="09XX XXX XXXX"></label>
        <hr class="section-divider">
        <div class="form-section-title"><span class="step-dot">2</span><div><h3>Purpose of clearance</h3><p>Tell the barangay why this document is needed.</p></div></div>
        <label class="form-full">Purpose <b>*</b><textarea name="purpose" rows="2" minlength="3" maxlength="300" placeholder="e.g. Employment requirements" required>{{ old('purpose', $draft['purpose'] ?? '') }}</textarea></label>
        @if($type->extra_fields)
            <div class="form-grid">@foreach($type->extra_fields as $field)
                @continue(in_array($field['key'] ?? '', ['civil_status','first_name','middle_name','last_name','suffix','date_of_birth','nationality','address','purpose','contact_number'], true))
                <label>{{ $field['label'] }} @if(!empty($field['required']))<b>*</b>@endif
                    <input name="extra[{{ $field['key'] }}]" maxlength="200" value="{{ old('extra.'.$field['key'], $draft['extra'][$field['key']] ?? '') }}" @if(!empty($field['required'])) required @endif>
                </label>
            @endforeach</div>
        @endif
        <hr class="section-divider">
        <div class="form-section-title"><span class="step-dot">3</span><div><h3>Privacy acknowledgment</h3><p>The information will be used for the requested document and staff verification.</p></div></div>
        @php($activeNotice = \App\Models\PrivacyNoticeVersion::current())
        <div class="privacy-box">{{ $activeNotice?->body ?? $barangay->privacy_notice }}@if($activeNotice)<p class="muted">Notice version {{ $activeNotice->version }}, effective {{ $activeNotice->effective_at->format('F j, Y') }}. <a href="{{ route('public.privacy') }}" target="_blank" rel="noopener">Read the full notice and your rights.</a></p>@endif</div>
        <label class="check-row"><input type="checkbox" name="privacy_consent" value="1" required @checked(old('privacy_consent', $draft['privacy_consent'] ?? false))><span>I have read the privacy notice and agree to submit my information for this application. <b>*</b></span></label>
        <div class="submit-row"><p>Your application is <strong>not submitted yet</strong>. On the next screen, you can review and edit your answers.</p><button class="btn btn-primary" type="submit">Review my details →</button></div>
    </form>
</div>
<script>
(() => {
    const dob = document.getElementById('clearance-dob');
    const age = document.getElementById('clearance-age');
    function refreshAge() {
        if (!dob.value) { age.value = ''; return; }
        const parts = dob.value.split('-').map(Number);
        if (parts.length !== 3 || parts.some(n => !Number.isInteger(n))) { age.value = ''; return; }
        const now = new Date();
        let years = now.getFullYear() - parts[0];
        if (now.getMonth() + 1 < parts[1] || (now.getMonth() + 1 === parts[1] && now.getDate() < parts[2])) years--;
        age.value = years >= 0 && years < 130 ? `${years} years old` : 'Invalid birth date';
    }
    dob.addEventListener('input', refreshAge);
    refreshAge();
})();
</script>
@endsection
