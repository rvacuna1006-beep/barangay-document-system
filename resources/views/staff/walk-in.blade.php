@extends('layouts.staff')
@section('title','Walk-in encoding')
@section('content')
<div class="section-heading"><div><span class="eyebrow">COUNTER ENCODING</span><h1>Walk-in application</h1><p>Encode a resident's request at the barangay hall. Verify identity and requirements before saving; the request then follows the normal review queue.</p></div></div>
<div class="two-column">
<section class="card panel">
<h2>Find a registered resident</h2>
<form method="GET" class="filter-row">
<label>Search registry<input name="resident_q" value="{{ $residentSearch }}" placeholder="First, middle or last name"></label>
<button class="btn btn-outline" type="submit">Search</button>
</form>
<p class="muted">Matching residents: {{ $residents->count() }}@if($residents->count() === 50) (first 50 shown)@endif.</p>
@if(auth()->user()->can('registry.manage'))
<a class="btn btn-outline" href="{{ route('admin.residents.create') }}">Add resident to registry →</a>
@endif
<p class="muted">If the resident is not in the registry, you may still encode the details below without linking a record.</p>
</section>
<section class="card panel">
<h2>What happens next</h2>
<ol class="timeline">
<li><strong>Saved as pending</strong><small>The request enters the same queue as online applications.</small></li>
<li><strong>Tracking link issued</strong><small>A private tracking link is shown once so the resident can follow up online.</small></li>
<li><strong>Review and release</strong><small>Verify requirements, approve, print and record the release.</small></li>
</ol>
</section>
</div>
<form method="POST" action="{{ route('staff.walk-in.store') }}">@csrf
<div class="card panel">
<h2>Application details</h2>
<div class="two-column">
<section>
<label class="form-full">Document type<select name="document_type_id" id="walk-in-type" required>@foreach($types as $type)<option value="{{ $type->id }}" @selected((string) $selectedTypeId === (string) $type->id)>{{ $type->name }}{{ $type->is_printable ? '' : ' (intake only)' }}</option>@endforeach</select></label>
<label class="form-full">Registered resident<select name="resident_id"><option value="">Not linked</option>@foreach($residents as $resident)<option value="{{ $resident->id }}" @selected((string) old('resident_id') === (string) $resident->id)>{{ $resident->fullName() }}@if($resident->purok) · {{ $resident->purok->name }}@endif</option>@endforeach</select></label>
<label class="form-full">First name<input name="first_name" value="{{ old('first_name') }}" required maxlength="100"></label>
<label class="form-full">Middle name<input name="middle_name" value="{{ old('middle_name') }}" maxlength="100"></label>
<label class="form-full">Last name<input name="last_name" value="{{ old('last_name') }}" required maxlength="100"></label>
<label class="form-full">Suffix<input name="suffix" value="{{ old('suffix') }}" maxlength="30"></label>
</section>
<section>
<label class="form-full">Date of birth<input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" required></label>
<label class="form-full">Civil status<select name="civil_status" required>@foreach(\App\Models\Resident::CIVIL_STATUSES as $status)<option value="{{ $status }}" @selected(old('civil_status') === $status)>{{ $status }}</option>@endforeach</select></label>
<label class="form-full">Nationality<input name="nationality" value="{{ old('nationality', 'Filipino') }}" required maxlength="80"></label>
<label class="form-full">Residential address<input name="address" value="{{ old('address') }}" required minlength="10" maxlength="400"></label>
<label class="form-full">Purpose<input name="purpose" value="{{ old('purpose') }}" required maxlength="300"></label>
<label class="form-full">Contact number<input name="contact_number" value="{{ old('contact_number') }}" maxlength="25"></label>
</section>
</div>
@php($typesWithExtras = $types->filter(fn ($type) => ! empty($type->extra_fields)))
@if($typesWithExtras->isNotEmpty())
<div id="walk-in-extra" hidden>
@foreach($typesWithExtras as $type)
<div data-extra-for="{{ $type->id }}" hidden>
<h3>Additional information for {{ $type->name }}</h3>
<div class="two-column">@foreach($type->extra_fields as $field)<label class="form-full">{{ $field['label'] }}@if(! empty($field['required'])) <small class="muted">(required)</small>@endif<input name="extra[{{ $field['key'] }}]" value="{{ old('extra.'.$field['key']) }}" maxlength="200"></label>@endforeach</div>
</div>
@endforeach
</div>
@endif
<div class="notice notice-warn"><strong>Counter verification.</strong> Confirm the applicant's identity and supporting requirements before saving. The checkbox and your account are recorded in the audit trail.</div>
<label class="check-row"><input type="checkbox" name="identity_verified" value="1" @checked(old('identity_verified'))><span>I verified the applicant's identity in person and the encoded details are accurate.</span></label>
<div class="action-buttons"><button class="btn btn-primary" type="submit">Save walk-in application</button><a class="btn btn-outline" href="{{ route('staff.requests.index') }}">Cancel</a></div>
</div>
</form>
@push('scripts')
<script>
(() => {
  const typeSelect = document.getElementById('walk-in-type');
  const wrapper = document.getElementById('walk-in-extra');
  if (!typeSelect || !wrapper) return;
  const groups = Array.from(wrapper.querySelectorAll('[data-extra-for]'));
  const sync = () => {
    let any = false;
    groups.forEach((group) => {
      const match = group.dataset.extraFor === typeSelect.value;
      group.hidden = !match;
      group.querySelectorAll('input, select, textarea').forEach((input) => { input.disabled = !match; });
      any = any || match;
    });
    wrapper.hidden = !any;
  };
  typeSelect.addEventListener('change', sync);
  sync();
})();
</script>
@endpush
@endsection
