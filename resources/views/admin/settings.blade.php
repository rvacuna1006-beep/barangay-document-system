@extends('layouts.staff')
@section('title','Barangay settings')
@section('content')
<div class="section-heading"><div><span class="eyebrow">ADMINISTRATION</span><h1>Barangay information</h1><p>Configure official identity and review the privacy notice before accepting real applications.</p></div></div>
<form method="POST" action="{{ route('admin.settings.update') }}" class="card panel settings-form">@csrf @method('PUT')<h2>Office details</h2>
<div class="form-grid"><label>Barangay name <b>*</b><input name="name" value="{{ old('name',$barangay->name) }}" required maxlength="150"></label><label>City / municipality<input name="municipality" value="{{ old('municipality',$barangay->municipality) }}" maxlength="150"></label><label>Province<input name="province" value="{{ old('province',$barangay->province) }}" maxlength="150"></label><label>Authorized signatory<input name="signatory_name" value="{{ old('signatory_name',$barangay->signatory_name) }}" maxlength="150"></label><label>Signatory designation <b>*</b><input name="signatory_title" value="{{ old('signatory_title',$barangay->signatory_title) }}" maxlength="150" required></label></div>
<label class="form-full">Barangay hall address<textarea name="office_address" rows="2" maxlength="500">{{ old('office_address',$barangay->office_address) }}</textarea></label>
<hr class="section-divider"><h2>Privacy notice</h2><p class="muted">The barangay's designated privacy officer should approve the notice, contact details, applicable retention, rights and processing purpose. This starter notice is not a substitute for the barangay's own policy.</p><label class="form-full">Public application privacy notice <b>*</b><textarea name="privacy_notice" rows="7" required maxlength="4000">{{ old('privacy_notice',$barangay->privacy_notice) }}</textarea></label>
<div class="notice {{ $barangay->accepting_requests ? 'notice-success' : 'notice-error' }}" role="status" style="margin: 1rem 0;">
    <strong>Saved application status: {{ $barangay->accepting_requests ? 'ENABLED' : 'DISABLED' }}</strong>
    <p style="margin: .4rem 0 0;">{{ $barangay->accepting_requests
        ? 'Public application forms are allowed by the barangay settings. They remain subject to any other service restrictions.'
        : 'The checkbox below will not enable applications until you click Save settings and all required fields pass validation.' }}</p>
</div>
<label class="check-row"><input type="checkbox" name="accepting_requests" value="1" {{ old('accepting_requests', $barangay->accepting_requests) ? 'checked':'' }}><span><strong>Enable public applications</strong> — Only after the barangay has approved its privacy notice, forms, signatories and issuing procedures.</span></label>
@if ($errors->any())
    <div class="notice notice-error" role="alert" style="margin: 1rem 0;">
        <strong>Settings were NOT saved. Please fix:</strong>
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
@if (session('success'))
    <div class="notice notice-success" role="status" style="margin: 1rem 0;">{{ session('success') }}</div>
@endif
<button type="submit" class="btn btn-primary">Save settings</button>
<p class="muted" style="margin-top:.5rem;">You must click Save settings. Simply checking the box and refreshing the page does not save it.</p>
</form>
<section class="card panel settings-form appearance-settings-card" aria-labelledby="appearance-heading">
    <div class="appearance-card-heading"><div><span class="eyebrow">DISPLAY PREFERENCES</span><h2 id="appearance-heading">Appearance & theme</h2><p class="muted">Choose light, dark, or automatically follow this device. Your choice is saved in this browser; it does not change the barangay's official documents.</p></div><span class="gradient-swatch" aria-hidden="true"></span></div>
    <div class="appearance-choices" role="group" aria-label="Color mode">
        <button type="button" class="appearance-choice" data-appearance-mode="light" aria-pressed="false"><span aria-hidden="true">☀</span><strong>Light</strong><small>Bright and clear</small></button>
        <button type="button" class="appearance-choice" data-appearance-mode="dark" aria-pressed="false"><span aria-hidden="true">☾</span><strong>Dark</strong><small>Calm and focused</small></button>
        <button type="button" class="appearance-choice" data-appearance-mode="system" aria-pressed="false"><span aria-hidden="true">◫</span><strong>Auto</strong><small>Follow device</small></button>
    </div>
    <p class="appearance-description" data-appearance-status role="status">Your preference is saved automatically in this browser.</p>
</section>
@endsection
