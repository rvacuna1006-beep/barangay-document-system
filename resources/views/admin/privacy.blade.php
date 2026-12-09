@extends('layouts.staff')
@section('title','Data privacy')
@section('content')
<div class="section-heading"><div><span class="eyebrow">ADMINISTRATION · RA 10173</span><h1>Data privacy compliance</h1><p>Versioned notice, consent evidence, retention schedule, data-subject requests and the designated Data Protection Officer.</p></div></div>

<div class="card panel">
<h2>Current privacy notice</h2>
@if($notice)
<p class="muted">Version <strong>{{ $notice->version }}</strong> · effective {{ $notice->effective_at->format('F j, Y') }} · hash <span class="mono">{{ Str::limit($notice->content_hash, 16, '…') }}</span>@if($notice->createdBy) · published by {{ $notice->createdBy->name }}@endif.</p>
<div class="privacy-box">{{ $notice->body }}</div>
<p class="muted">Consent records keep the hash of the wording each person agreed to. Editing a notice never rewrites history — publish a new version instead.</p>
@else
<div class="notice notice-warn">No active notice. Applications cannot honestly collect consent until a version is activated.</div>
@endif
<p class="muted">Public page: <a href="{{ route('public.privacy') }}" target="_blank" rel="noopener">/privacy</a></p>
</div>

<div class="two-column">
<section class="card panel">
<h2>Publish a new version</h2>
<p class="muted">Use a new version label for every wording change. Activation is immediate and applies to new consents only.</p>
<form method="POST" action="{{ route('admin.privacy.notices.store') }}">@csrf
<div class="form-grid">
<label>Version <b>*</b><input name="version" required maxlength="20" value="{{ old('version') }}" placeholder="2.0"></label>
<label>Effective date <b>*</b><input type="date" name="effective_at" required value="{{ old('effective_at', now()->toDateString()) }}"></label>
</div>
<label class="form-full">Title <b>*</b><input name="title" required maxlength="150" value="{{ old('title', 'Barangay privacy notice') }}"></label>
<label class="form-full">Summary (internal)<input name="summary" maxlength="300" value="{{ old('summary') }}" placeholder="What changed and why"></label>
<label class="form-full">Notice text <b>*</b><textarea name="body" rows="10" required minlength="50" maxlength="20000" placeholder="Purpose, lawful basis, data collected, retention, rights, DPO contact, NPC complaint route">{{ old('body') }}</textarea></label>
<label class="check-row"><input type="checkbox" name="activate" value="1" @checked(old('activate'))><span>Activate this version immediately</span></label>
<div class="action-buttons"><button class="btn btn-primary">Save notice version</button></div>
</form>
</section>

<section class="card panel">
<h2>Notice versions</h2>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Version</th><th>Effective</th><th>Status</th><th>Consents</th><th></th></tr></thead><tbody>
@forelse($versions as $version)
<tr><td><strong>{{ $version->version }}</strong>@if($version->summary)<br><small class="muted">{{ $version->summary }}</small>@endif</td><td>{{ $version->effective_at->format('M j, Y') }}</td><td>@if($version->is_active)<span class="status-pill status-released">Active</span>@else<span class="status-pill">Superseded</span>@endif</td><td>{{ $version->consents()->count() }}</td><td>@if(! $version->is_active)@can('privacy.manage')<form method="POST" action="{{ route('admin.privacy.notices.activate', $version) }}">@csrf @method('PATCH')<button class="btn btn-outline" onclick="return confirm('Show version {{ $version->version }} to new data subjects?')">Activate</button></form>@endcan @endif</td></tr>
@empty<tr><td colspan="5" class="empty-row">No versions yet.</td></tr>@endforelse
</tbody></table></div>
</section>
</div>

<div class="two-column">
<section class="card panel">
<h2>Data Protection Officer</h2>
@if($officer)
<p>Designated: <strong>{{ $officer->name }}</strong> · {{ $officer->title }} · designated {{ $officer->designated_at->format('F j, Y') }}</p>
<p class="muted">Published contact: {{ $officer->email }}@if($officer->phone) · {{ $officer->phone }}@endif</p>
@else
<div class="notice notice-warn">No DPO recorded. RA 10173 s.21 requires a designated officer and a published contact.</div>
@endif
@can('privacy.manage')
<details @if(!$officer) open @endif><summary class="muted">Record a new or replacement DPO</summary>
<form method="POST" action="{{ route('admin.privacy.dpo.store') }}">@csrf
<div class="form-grid">
<label>Full name <b>*</b><input name="name" required maxlength="150" value="{{ old('name') }}"></label>
<label>Designation <b>*</b><input name="title" required maxlength="150" value="{{ old('title', 'Data Protection Officer') }}"></label>
<label>Email <b>*</b><input type="email" name="email" required maxlength="254" value="{{ old('email') }}"></label>
<label>Phone<input name="phone" maxlength="50" value="{{ old('phone') }}"></label>
<label>Designated on <b>*</b><input type="date" name="designated_at" required value="{{ old('designated_at', now()->toDateString()) }}"></label>
</div>
<label class="form-full">Notes<textarea name="notes" rows="2" maxlength="1000">{{ old('notes') }}</textarea></label>
<label class="check-row"><input type="checkbox" name="activate" value="1" @checked(old('activate', true))><span>Make this the active DPO</span></label>
<div class="action-buttons"><button class="btn btn-primary">Save DPO record</button></div>
</form></details>
@if($officers->count() > 1)<h3>Previous designations</h3><ul>@foreach($officers->skip(1) as $previous)<li>{{ $previous->name }} · {{ $previous->title }} · {{ $previous->designated_at->format('M j, Y') }}</li>@endforeach</ul>@endif
@endcan
</section>

<section class="card panel">
<h2>Retention and deletion schedule</h2>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Record</th><th>Kept for</th><th>Then</th></tr></thead><tbody>
<tr><td>Released document requests</td><td>{{ $retention['released_request_years'] }} years</td><td>Applicant data anonymized, issuance metadata kept</td></tr>
<tr><td>Rejected / voided requests</td><td>{{ $retention['closed_request_months'] }} months</td><td>Deleted with their timeline</td></tr>
<tr><td>Consent ledger</td><td>{{ $retention['consent_years'] }} years</td><td>Deleted</td></tr>
<tr><td>Activity (audit) log</td><td>{{ $retention['audit_log_years'] }} years</td><td>Deleted</td></tr>
<tr><td>Blotter / KP cases</td><td>Legal records</td><td>Never purged automatically</td></tr>
</tbody></table></div>
<p class="muted">Enforced monthly by <span class="mono">php artisan barangay:privacy:purge --force</span>. Run it without <span class="mono">--force</span> to see what would be affected; nothing changes on a dry run.</p>
@if($lastPurge)<p class="muted">Last enforced {{ $lastPurge->created_at->format('M j, Y g:i A') }}: {{ json_encode($lastPurge->details) }}</p>@else<p class="muted">Never enforced from this installation yet.</p>@endif
<p class="muted">{{ $activeRequests }} request(s) are still in process and are never touched by the schedule.</p>
</section>
</div>

<section class="card panel">
<h2>Consent ledger <small class="muted">({{ $consentCount }} records, latest 50)</small></h2>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Granted</th><th>Data subject</th><th>Channel</th><th>Notice</th><th>Purpose</th><th>Lawful basis</th></tr></thead><tbody>
@forelse($consents as $consent)
<tr><td>{{ $consent->granted_at?->format('M j, Y g:i A') }}</td><td>{{ $consent->subject_name }}</td><td>{{ $consent->sourceLabel() }}</td><td>{{ $consent->notice?->version ?? 'Pre-version notice' }}</td><td>{{ $consent->purpose ?? '—' }}</td><td>{{ $consent->lawful_basis }}</td></tr>
@empty<tr><td colspan="6" class="empty-row">No consents recorded yet.</td></tr>@endforelse
</tbody></table></div>
</section>

<section class="card panel">
<h2>Data-subject requests</h2>
<p class="muted">Exports and erasures are performed from a resident profile. Every action is logged with its reference.</p>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Reference</th><th>Subject</th><th>Type</th><th>Status</th><th>Handled by</th><th>Completed</th><th>Outcome</th></tr></thead><tbody>
@forelse($dsar as $entry)
<tr><td class="mono">{{ $entry->reference }}</td><td>{{ $entry->subject_name }}</td><td>{{ $entry->typeLabel() }}</td><td>{{ ucfirst($entry->status) }}</td><td>{{ $entry->handler?->name ?? '—' }}</td><td>{{ $entry->completed_at?->format('M j, Y') ?? '—' }}</td><td>{{ $entry->outcome ?? '—' }}</td></tr>
@empty<tr><td colspan="7" class="empty-row">No data-subject requests yet.</td></tr>@endforelse
</tbody></table></div>
</section>

<div class="card panel">
<h2>How this page supports RA 10173</h2>
<ul>
<li><strong>s.11–13 (lawful processing, retention):</strong> notice versions and the retention table define purpose and disposal limits.</li>
<li><strong>s.16(b) right to be informed:</strong> the active version is shown before consent and published at <span class="mono">/privacy</span>.</li>
<li><strong>s.16(c)–(e) access, objection, erasure:</strong> export and erasure actions on a resident profile, with a logged reference.</li>
<li><strong>s.20–21 (security, accountability, DPO):</strong> consent hashes, audit trail and the DPO register above.</li>
</ul>
</div>
@endsection
