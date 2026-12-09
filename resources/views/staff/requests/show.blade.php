@extends('layouts.staff')
@section('title','Review application')
@section('content')
@if(session('walk_in_tracking_url'))<div class="notice notice-warn"><strong>Walk-in application encoded.</strong> Give the applicant this private tracking link; it is shown only once: <span class="mono">{{ session('walk_in_tracking_url') }}</span></div>@endif
<a class="backlink" href="{{ route('staff.requests.index') }}">← All requests</a>
<div class="section-heading"><div><span class="eyebrow">APPLICATION {{ $documentRequest->reference }}</span><h1>{{ $documentRequest->type->name }}</h1><p>Revision {{ $documentRequest->revision_count }} · Submitted {{ $documentRequest->created_at->format('F j, Y \a\t g:i A') }}</p></div><span class="status-pill status-{{ $documentRequest->status }}">{{ $documentRequest->statusLabel() }}</span></div>
<div class="two-column"><section class="card panel"><h2>Applicant details</h2><p class="muted">These details are encrypted at rest and visible only to authorized staff.</p>@php($info=$documentRequest->personal_data)<div class="detail-grid"><div><small>Full name</small><strong>{{ $documentRequest->applicantName() }}</strong></div><div><small>Date of birth</small><strong>{{ $info['date_of_birth'] ?? '—' }}</strong></div><div><small>Age (today)</small><strong>{{ !empty($info['date_of_birth']) ? (int) \Carbon\CarbonImmutable::parse($info['date_of_birth'])->diffInYears(today()).' years' : '—' }}</strong></div><div><small>Civil status</small><strong>{{ $info['civil_status'] ?? '—' }}</strong></div><div><small>Nationality</small><strong>{{ $info['nationality'] ?? '—' }}</strong></div><div><small>Contact</small><strong>{{ $info['contact_number'] ?? '—' }}</strong></div><div><small>Residential address</small><strong>{{ $info['address'] ?? '—' }}</strong></div><div><small>Purpose</small><strong>{{ $info['purpose'] ?? '—' }}</strong></div><div><small>{{ $documentRequest->source === 'walk_in' ? 'Counter attestation recorded' : 'Privacy notice accepted' }}</small><strong>{{ $documentRequest->privacy_accepted_at?->format('M j, Y g:i A') }}</strong></div><div><small>Intake</small><strong>{{ $documentRequest->source === 'walk_in' ? 'Walk-in (staff encoded)' : 'Online' }}</strong></div>@if($documentRequest->resident)<div><small>Linked resident</small><strong>@if(auth()->user()->can('registry.view'))<a href="{{ route('admin.residents.show', $documentRequest->resident) }}">{{ $documentRequest->resident->fullName() }}</a>@else{{ $documentRequest->resident->fullName() }}@endif</strong></div>@endif</div>
@if(!empty($info['extra']))<h3>Additional information</h3><div class="detail-grid">@foreach($documentRequest->type->extra_fields ?? [] as $field)@continue(in_array($field['key'] ?? '', ['civil_status','first_name','middle_name','last_name','suffix','date_of_birth','nationality','address','purpose','contact_number'], true))<div><small>{{ $field['label'] }}</small><strong>{{ $info['extra'][$field['key']] ?? '—' }}</strong></div>@endforeach</div>@endif
@if(!$documentRequest->type->is_printable)<div class="notice notice-warn"><strong>Cedula intake only.</strong> Any printed sheet is marked as a preparation worksheet. Official issuance must be handled by the authorized treasury.</div>@endif
</section><div class="stack">
@can('registry.view')
<section class="card panel"><h2>Registry record</h2>
@if($documentRequest->resident)
<p class="muted">Linked to <a href="{{ route('admin.residents.show', $documentRequest->resident) }}">{{ $documentRequest->resident->fullName() }}</a>@if($documentRequest->resident->residency_since) · resident since {{ $documentRequest->resident->residency_since->format('M j, Y') }}@endif.</p>
@else
<p class="muted">Link this application to a registry resident so tenure and household records stay consistent.</p>
@can('requests.manage')
<form method="POST" action="{{ route('staff.requests.resident', $documentRequest) }}">@csrf
<label class="form-full">Registry resident<select name="resident_id" required><option value="">Select a resident</option>@foreach($residents as $resident)<option value="{{ $resident->id }}">{{ $resident->fullName() }}@if($resident->purok) · {{ $resident->purok->name }}@endif</option>@endforeach</select></label>
<div class="action-buttons"><button class="btn btn-outline">Link resident</button></div>
</form>
@if($residents->count() >= 300)<p class="muted">Showing the first 300 residents. Add the resident to the registry first if they are missing.</p>@endif
@endcan
@endif
</section>
@endcan
<section class="card panel"><h2>Staff processing</h2><p class="muted">Verify the applicant and document requirements before approval. Only approve after confirming the checkbox; the decision is recorded in the audit log.</p>
@if(in_array($documentRequest->status,['pending','under_review','needs_correction']))
<form action="{{ route('staff.requests.status',$documentRequest) }}" method="POST">@csrf<label class="form-full">Processing note or reason (avoid sensitive personal details)<textarea name="note" rows="3" maxlength="1000" placeholder="Required if rejecting or requesting correction"></textarea></label><div class="action-buttons">
@if(in_array($documentRequest->status,['pending','needs_correction']))<button class="btn btn-outline" name="status" value="under_review">Start review</button>@endif
@if($documentRequest->status === 'under_review')<label class="check-row verification-check"><input type="checkbox" name="verified_requirements" value="1"><span>I verified the applicant's details, applicable requirements and authorization to issue this document.</span></label><button class="btn btn-primary" name="status" value="approved" onclick="return confirm('Confirm that the application was verified and approved?')">Approve request</button>@endif
@if(in_array($documentRequest->status,['pending','under_review']))<button class="btn btn-outline" name="status" value="needs_correction">Needs correction</button>@endif
<button class="btn btn-danger" name="status" value="rejected" onclick="return confirm('Reject this request? A reason is required.')">Reject</button></div></form>
@elseif(in_array($documentRequest->status,['approved','ready_for_release']))
<form method="POST" action="{{ route('staff.requests.prepare',$documentRequest) }}">@csrf<button class="btn btn-primary" type="submit">{{ $documentRequest->type->is_printable ? 'Record printing & open document →':'Prepare cedula worksheet (not official) →' }}</button></form>
@if($documentRequest->status === 'ready_for_release')<a class="btn btn-outline" href="{{ route('staff.requests.print',$documentRequest) }}" target="_blank" rel="noopener noreferrer">Open prepared document (no recount) ↗</a><form method="POST" action="{{ route('staff.requests.release',$documentRequest) }}">@csrf<button class="btn btn-outline" type="submit" onclick="return confirm('Confirm the document was physically issued through the approved barangay process?')">Mark as released</button></form>@endif
@elseif($documentRequest->status === 'released')<a class="btn btn-outline" target="_blank" rel="noopener" href="{{ route('staff.requests.print',$documentRequest) }}">View print copy ↗</a><a class="btn btn-outline" target="_blank" rel="noopener" href="{{ route('staff.requests.claim-slip',$documentRequest) }}">Print claim / release slip ↗</a><p class="muted">Released {{ $documentRequest->released_at?->format('M j, Y g:i A') }}</p>
@else<p class="muted">No further processing actions are available for this status.</p>@endif
@if(in_array($documentRequest->status,['pending','under_review','needs_correction','approved']))
<details><summary class="muted">Void this request (encoded in error)</summary><form method="POST" action="{{ route('staff.requests.void',$documentRequest) }}">@csrf<label class="form-full">Reason<input name="reason" required minlength="5" maxlength="1000" placeholder="Why is this request being voided?"></label><div class="action-buttons"><button class="btn btn-danger" onclick="return confirm('Void this request? This cannot be undone.')">Void request</button></div></form></details>
@endif
@if($documentRequest->issuance)<p class="muted">Preparation attempts: {{ $documentRequest->issuance->print_count }} · Last prepared: {{ $documentRequest->issuance->printed_at?->format('M j, Y g:i A') }}</p>@endif</section>
@if($documentRequest->issuances->isNotEmpty())
<section class="card panel"><h2>Issued copies & control numbers</h2>
<p class="muted">A copy keeps its control number forever. Voiding marks the old number void and links it to its replacement; nothing is renumbered.</p>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Control no.</th><th>Prepared</th><th>Released</th><th>Status</th><th></th></tr></thead><tbody>
@foreach($documentRequest->issuances->sortByDesc('id') as $copy)
<tr><td class="mono">{{ $copy->control_number ?? 'Pending' }}</td><td>{{ $copy->printed_at?->format('M j, Y g:i A') ?? '—' }}</td><td>{{ $copy->released_at?->format('M j, Y g:i A') ?? '—' }}</td><td>@if($copy->isVoided())<span class="status-pill status-rejected">Voided {{ $copy->voided_at->format('M j, Y') }}</span>@else<span class="status-pill status-released">Current</span>@endif</td><td>@if($copy->control_number)@can('requests.manage')<a href="{{ route('public.verify',['control'=>$copy->control_number,'code'=>\App\Support\DocumentVerification::code($copy)]) }}" target="_blank" rel="noopener">Verify ↗</a>@endcan @endif @if($copy->void_reason)<br><small class="muted">{{ $copy->void_reason }}</small>@endif @if($copy->supersededBy)<br><small class="muted">Replaced by {{ $copy->supersededBy->control_number }}</small>@endif</td></tr>
@endforeach
</tbody></table></div>
@if(in_array($documentRequest->status,['ready_for_release','released']))
<details><summary class="muted">Void this copy and issue a replacement</summary>
<form method="POST" action="{{ route('staff.requests.reissue',$documentRequest) }}">@csrf
<label class="form-full">Reason for voiding <b>*</b><textarea name="reason" rows="2" required minlength="10" maxlength="1000" placeholder="Wrong details, damaged print, recalled by the barangay..."></textarea></label>
<div class="action-buttons"><button class="btn btn-danger" onclick="return confirm('Void the current copy and prepare a replacement with a new control number?')">Void &amp; reissue</button></div>
</form></details>
@endif
</section>
@endif
<section class="card panel"><h2>Processing timeline</h2><p class="muted">Each status change is retained, including resident corrections.</p><ol class="timeline">@foreach($documentRequest->statusLogs->sortByDesc('created_at') as $log)<li><strong>{{ ucwords(str_replace('_',' ',$log->to_status)) }}</strong><small>{{ $log->created_at->format('M j, Y · g:i A') }}</small>@if($log->note)<p>{{ $log->note }}</p>@endif</li>@endforeach</ol></section></div></div>
<section class="card panel"><h2>Resident notification delivery</h2><p class="muted">Delivery results for status messages sent to the applicant. Phone numbers and email addresses are never stored here.</p>@if($documentRequest->notificationDeliveries->isEmpty())<p class="muted">No notification delivery records yet.</p>@else<div class="table-wrap" role="region" aria-label="Notification delivery records" tabindex="0"><table><thead><tr><th>When</th><th>Channel</th><th>Status message</th><th>Result</th><th>Reason</th></tr></thead><tbody>@foreach($documentRequest->notificationDeliveries->sortByDesc('created_at') as $delivery)<tr><td>{{ $delivery->created_at?->format('M j, Y g:i A') ?? '—' }}</td><td>{{ strtoupper($delivery->channel) }}</td><td>{{ $delivery->request_status ?? '—' }}</td><td><span class="status-pill status-{{ $delivery->status === 'sent' ? 'released' : ($delivery->status === 'failed' ? 'rejected' : 'pending') }}">{{ ucfirst($delivery->status) }}</span></td><td>{{ $delivery->reason ?? '—' }}</td></tr>@endforeach</tbody></table></div>@endif</section>
@include('staff.requests.partials.treasury')
@endsection
