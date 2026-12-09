@extends('layouts.public')
@section('title', 'Review '.$type->name.' Application')
@section('content')
<div class="narrow">
    <a class="backlink" href="{{ isset($correction) ? route('public.correction.form', ['reference'=>$correction->reference,'token'=>$trackingToken]) : route('public.form', $type) }}">← Edit application</a>
    <div class="page-heading">
        <span class="eyebrow">BARANGAY DOCUMENT REQUEST • STEP 2 OF 3</span>
        <h1>Review your information</h1>
        <p>{{ isset($correction) ? 'Confirm the corrected details before sending them back to staff for review.' : 'Check your details carefully. Nothing has been submitted to the barangay staff yet.' }}</p>
    </div>
    <ol class="application-steps" aria-label="Application progress">
        <li class="complete">✓ Fill out</li><li class="active" aria-current="step">2 · Review</li><li>3 · Submit</li>
    </ol>
    @if($errors->any())<div class="notice notice-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <section class="card application-card">
        <div class="form-section-title"><span class="step-dot">✓</span><div><h3>{{ $type->name }} Application</h3><p>{{ $type->name }} • Awaiting final confirmation</p></div></div>
        <div class="detail-grid review-details">
            <div><small>First Name</small><strong>{{ $draft['first_name'] }}</strong></div>
            <div><small>Middle Name</small><strong>{{ ($draft['middle_name'] ?? '') ?: '—' }}</strong></div>
            <div><small>Last Name</small><strong>{{ $draft['last_name'] }}</strong></div>
            <div><small>Suffix</small><strong>{{ ($draft['suffix'] ?? '') ?: '—' }}</strong></div>
            <div><small>Date of Birth</small><strong>{{ \Carbon\CarbonImmutable::parse($draft['date_of_birth'])->format('F j, Y') }}</strong></div>
            <div><small>Age (as of today)</small><strong>{{ $age }} years old</strong></div>
            <div><small>Civil Status</small><strong>{{ $draft['civil_status'] }}</strong></div>
            <div><small>Nationality</small><strong>{{ $draft['nationality'] }}</strong></div>
            <div><small>Complete Address</small><strong>{{ $draft['address'] }}</strong></div>
            <div><small>Contact Number</small><strong>{{ ($draft['contact_number'] ?? '') ?: 'Not provided' }}</strong></div>
            <div class="review-wide"><small>Purpose</small><strong>{{ $draft['purpose'] }}</strong></div>
            @foreach($type->extra_fields ?? [] as $field)
                @continue(in_array($field['key'] ?? '', ['civil_status','first_name','middle_name','last_name','suffix','date_of_birth','nationality','address','purpose','contact_number'], true))
                <div><small>{{ $field['label'] }}</small><strong>{{ $draft['extra'][$field['key']] ?? '—' }}</strong></div>
            @endforeach
        </div>
        <div class="notice notice-warn"><strong>Final check:</strong> This is a request, not an issued clearance. Barangay staff must still verify your information and approve the document.</div>
        <form method="POST" action="{{ isset($correction) ? route('public.correction.submit', ['reference'=>$correction->reference,'token'=>$trackingToken]) : route('public.submit', $type) }}">
            @csrf
            <label class="check-row"><input type="checkbox" name="confirm_details" value="1" required><span>I confirm that the details above are correct and I want to submit this application to the barangay. <b>*</b></span></label>
            <div class="submit-row"><a href="{{ isset($correction) ? route('public.correction.form', ['reference'=>$correction->reference,'token'=>$trackingToken]) : route('public.form', $type) }}" class="btn btn-outline">← Edit information</a><button type="submit" class="btn btn-primary">{{ isset($correction) ? 'Submit corrections →' : 'Final submit →' }}</button></div>
        </form>
    </section>
</div>
@endsection
