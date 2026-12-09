@extends('layouts.public')
@section('title','Track document request')
@section('content')
<div class="narrow"><div class="page-heading"><span class="eyebrow">REQUEST TRACKER</span><h1>Check your application status</h1><p>Use the reference number and private tracking code you received after submitting your request.</p></div>
@if($errors->any())<div class="notice notice-error">Please enter a valid reference and 48-character tracking code.</div>@endif
<form class="card application-card" method="POST" action="{{ route('public.track.lookup') }}">@csrf<label class="form-full">Reference number<input name="reference" value="{{ old('reference') }}" placeholder="BRG-YYMMDD-XXXXXXXXXX" maxlength="40" required></label><label class="form-full">Private tracking code<input name="tracking_code" value="{{ old('tracking_code') }}" maxlength="48" minlength="48" required autocomplete="off"></label><p class="muted">Do not share your tracking code publicly. For lost codes or corrections, contact the barangay hall.</p><button type="submit" class="btn btn-primary">View status →</button></form></div>
@endsection
