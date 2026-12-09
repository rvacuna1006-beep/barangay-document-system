@extends('layouts.staff')
@section('title','Resident profile')
@section('content')
<a class="backlink" href="{{ route('admin.residents.index') }}">← Resident registry</a>
<div class="section-heading"><div><span class="eyebrow">RESIDENT PROFILE</span><h1>{{ $resident->fullName() }}</h1><p>{{ $resident->purok?->name ?? 'Purok not recorded' }}@if($resident->household) · Household {{ $resident->household->household_number }}@endif</p></div><span class="status-pill status-{{ $resident->residency_status === 'active' ? 'released' : 'rejected' }}">{{ ucfirst($resident->residency_status) }}</span></div>
<div class="two-column">
<section class="card panel">
<h2>Registry details</h2>
<div class="detail-grid">
<div><small>Full name</small><strong>{{ $resident->fullName() }}</strong></div>
<div><small>Sex</small><strong>{{ ucfirst($resident->sex ?? '—') }}</strong></div>
<div><small>Date of birth</small><strong>{{ $resident->date_of_birth?->format('F j, Y') ?? '—' }}</strong></div>
<div><small>Age (today)</small><strong>{{ $resident->age() ?? '—' }}</strong></div>
<div><small>Civil status</small><strong>{{ $resident->civil_status ?? '—' }}</strong></div>
<div><small>Nationality</small><strong>{{ $resident->nationality ?? '—' }}</strong></div>
<div><small>Occupation</small><strong>{{ $resident->occupation ?? '—' }}</strong></div>
<div><small>Contact</small><strong>{{ $resident->contact_number ?? '—' }}</strong></div>
<div><small>Email</small><strong>{{ $resident->email ?? '—' }}</strong></div>
<div><small>Address</small><strong>{{ $resident->address ?? '—' }}</strong></div>
<div><small>Resident since</small><strong>{{ $resident->residency_since?->format('F j, Y') ?? '—' }}</strong></div>
<div><small>Household head</small><strong>{{ $resident->is_household_head ? 'Yes' : 'No' }}</strong></div>
<div><small>Voter</small><strong>{{ $resident->is_registered_voter ? 'Registered' : 'Not registered' }}{{ $resident->precinct ? ' · Precinct '.$resident->precinct : '' }}</strong></div>
<div><small>Privacy consent</small><strong>{{ $resident->data_privacy_consent_at?->format('M j, Y g:i A') ?? 'Not recorded' }}</strong></div>
</div>
<h3>Sector tags</h3>
<p>@forelse($resident->sectorKeys() as $sector)<span class="status-pill">{{ $sector }}</span> @empty<span class="muted">No sector tags recorded.</span>@endforelse</p>
@if($resident->sector_notes)<p class="muted">{{ $resident->sector_notes }}</p>@endif
</section>
@can('requests.view')
<section class="card panel">
<h2>Document requests</h2>
<p class="muted">Requests linked to this registry record. Older online requests are matched by hand.</p>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Reference</th><th>Document</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($resident->requests->sortByDesc('created_at')->take(10) as $request)<tr><td class="mono">{{ $request->reference }}</td><td>{{ $request->type?->name ?? '—' }}</td><td><span class="status-pill status-{{ $request->status }}">{{ $request->statusLabel() }}</span></td><td><a href="{{ route('staff.requests.show', $request) }}">Open →</a></td></tr>
@empty<tr><td colspan="4" class="empty-row">No linked requests yet.</td></tr>@endforelse
</tbody></table></div>
</section>
@endcan
</div>
@can('privacy.manage')
<section class="card panel">
<h2>Data privacy requests (RA 10173)</h2>
<p class="muted">Export produces a JSON copy of this resident's registry data, linked requests, consents and blotter involvement, and records a data-subject request reference. Erasure removes the registry record and anonymizes linked requests; it is refused while applications are still in process or a blotter case exists.@if($privacyOfficer) DPO: {{ $privacyOfficer->name }} ({{ $privacyOfficer->email }}).@endif</p>
<div class="two-column">
<div>
<h3>Export data</h3>
<form method="POST" action="{{ route('admin.privacy.residents.export', $resident) }}">@csrf<div class="action-buttons"><button class="btn btn-outline">Download JSON export</button></div></form>
</div>
<div>
<h3>Erase data</h3>
<details><summary class="muted">Erase this resident's personal data</summary>
<form method="POST" action="{{ route('admin.privacy.residents.erase', $resident) }}">@csrf
<label class="form-full">Type the full name to confirm <b>*</b><input name="confirm_name" required maxlength="200" autocomplete="off"></label>
<label class="form-full">Reason for erasure <b>*</b><textarea name="reason" rows="2" required minlength="10" maxlength="1000" placeholder="Data-subject request, reference, or legal basis"></textarea></label>
<div class="action-buttons"><button class="btn btn-danger" onclick="return confirm('Erase this registry record and anonymize linked requests? This cannot be undone.')">Erase personal data</button></div>
</form></details>
</div>
</div>
@if($dsarRequests->isNotEmpty())
<h3>Previous data-subject requests</h3>
<ul>@foreach($dsarRequests as $entry)<li>{{ $entry->reference }} · {{ $entry->typeLabel() }} · {{ $entry->completed_at?->format('M j, Y') ?? '—' }} · {{ $entry->outcome }}</li>@endforeach</ul>
@endif
</section>
@endcan
@can('registry.manage')
<section class="card panel">
<h2>Update record</h2>
<p class="muted">Every update is written to the activity log with your account and the changed fields.</p>
<form method="POST" action="{{ route('admin.residents.update', $resident) }}">@csrf @method('PUT')
@include('admin.residents.partials.form')
<div class="action-buttons"><button class="btn btn-primary">Save changes</button></div>
</form>
</section>
@endcan
@endsection
