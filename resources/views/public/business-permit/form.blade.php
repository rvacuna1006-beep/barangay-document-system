@extends('layouts.public')
@section('title','Apply for a business permit')
@section('content')
<div class="section-head"><div><span class="eyebrow">BUSINESS PERMIT</span><h2>Apply for a barangay business permit</h2><p>Submit your business details for barangay verification and approval.</p></div></div>
<div class="card panel">
<form method="POST" action="{{ route('public.business-permit.submit') }}">@csrf
<div class="form-grid">
<label>Business name <b>*</b><input name="business_name" required maxlength="200" value="{{ old('business_name') }}"></label>
<label>Owner name <b>*</b><input name="owner_name" required maxlength="200" value="{{ old('owner_name') }}"></label>
<label class="form-full">Business address <b>*</b><textarea name="business_address" required maxlength="1000" rows="3">{{ old('business_address') }}</textarea></label>
<label>Nature of business <b>*</b><input name="nature_of_business" required maxlength="200" value="{{ old('nature_of_business') }}"></label>
<label>Capitalization (PHP)<input type="number" name="capitalization" min="0" step="0.01" value="{{ old('capitalization') }}"></label>
</div>
<div class="action-buttons"><button class="btn btn-primary" type="submit">Submit application</button></div>
</form>
</div>
@endsection