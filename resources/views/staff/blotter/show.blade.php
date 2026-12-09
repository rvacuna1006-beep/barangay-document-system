@extends('layouts.staff')
@section('title','Case '.$case->case_number)
@section('content')
<a class="backlink" href="{{ route('staff.blotter.index') }}">← Blotter &amp; cases</a>
<div class="section-heading"><div><span class="eyebrow">KATARUNGANG PAMBARANGAY · {{ $case->case_number }}</span><h1>{{ $case->subject }}</h1><p>Docketed {{ $case->created_at->format('F j, Y \a\t g:i A') }}@if($case->creator) by {{ $case->creator->name }}@endif</p></div><span class="status-pill status-{{ $case->isOpen() ? 'pending' : 'released' }}">{{ $case->statusLabel() }}</span></div>
<div class="two-column">
<section class="card panel">
<h2>Complaint</h2>
<div class="detail-grid">
<div><small>Incident date and time</small><strong>{{ $case->incident_at?->format('M j, Y g:i A') ?? '—' }}</strong></div>
<div><small>Place of incident</small><strong>{{ $case->incident_location ?: '—' }}</strong></div>
<div><small>Status</small><strong>{{ $case->statusLabel() }}</strong></div>
<div><small>Settled</small><strong>{{ $case->settled_at?->format('M j, Y') ?? '—' }}</strong></div>
</div>
<h3>Narrative</h3>
<p>{{ $case->complaint_details }}</p>
</section>
<section class="card panel">
<h2>Parties</h2>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Role</th><th>Name</th><th>Address / contact</th><th></th></tr></thead><tbody>
@foreach($case->parties as $party)
<tr>
<td>{{ ucfirst($party->role) }}</td>
<td>{{ $party->name }}@if($party->resident)<br><small>@if(auth()->user()->can('registry.view'))<a href="{{ route('admin.residents.show', $party->resident) }}">Registry record →</a>@else Registry record linked @endif</small>@endif</td>
<td><small>{{ $party->address ?: '—' }}@if($party->contact_number)<br>{{ $party->contact_number }}@endif</small></td>
<td>@can('blotter.manage')<a href="{{ route('staff.blotter.summons', [$case, $party]) }}" target="_blank" rel="noopener noreferrer">Summons ↗</a>@endcan</td>
</tr>
@endforeach
</tbody></table></div>
@can('blotter.manage')
<h3>Add party</h3>
<form method="POST" action="{{ route('staff.blotter.parties.store', $case) }}">@csrf
<label class="form-full">Role<select name="role">@foreach($partyRoles as $role)<option value="{{ $role }}">{{ ucfirst($role) }}</option>@endforeach</select></label>
<label class="form-full">Name<input name="name" required maxlength="200"></label>
<label class="form-full">Registry record (optional)<select name="resident_id"><option value="">Not linked</option>@foreach($residents as $resident)<option value="{{ $resident->id }}">{{ $resident->fullName() }}</option>@endforeach</select></label>
<label class="form-full">Address<input name="address" maxlength="255"></label>
<label class="form-full">Contact number<input name="contact_number" maxlength="25"></label>
<label class="form-full">Notes<input name="notes" maxlength="500"></label>
<div class="action-buttons"><button class="btn btn-outline">Add party</button></div>
</form>
@endcan
</section>
</div>
<div class="two-column">
<section class="card panel">
<h2>Hearings</h2>
@if($case->nextHearing() || $case->hearings->isNotEmpty())<p><a class="btn btn-outline" target="_blank" rel="noopener noreferrer" href="{{ route('staff.blotter.hearing-notice', $case) }}">Print notice of hearing ↗</a></p>@endif
@forelse($case->hearings as $hearing)
<div class="card">
<strong>{{ $hearing->scheduled_at?->format('M j, Y g:i A') }}</strong> · {{ $hearing->location ?: 'Venue not set' }} · <span class="status-pill">{{ ucfirst($hearing->status) }}</span>
<p class="muted">{{ $hearing->purpose ?: 'No stated purpose' }}@if($hearing->mediator) · Mediator: {{ $hearing->mediator->name }}@endif</p>
@if($hearing->minutes)<p>{{ $hearing->minutes }}</p>@endif
@can('blotter.manage')
<form method="POST" action="{{ route('staff.blotter.hearings.update', [$case, $hearing]) }}">@csrf @method('PATCH')
<label class="form-full">Minutes<textarea name="minutes" rows="2" maxlength="5000">{{ $hearing->minutes }}</textarea></label>
<div class="action-buttons"><select name="status" aria-label="Hearing status">@foreach($hearingStatuses as $status)<option value="{{ $status }}" @selected($hearing->status === $status)>{{ ucfirst($status) }}</option>@endforeach</select><button class="btn btn-outline">Save hearing</button></div>
</form>
@endcan
</div>
@empty
<p class="muted">No hearings scheduled for this case.</p>
@endforelse
@can('blotter.manage')
<h3>Schedule hearing</h3>
<form method="POST" action="{{ route('staff.blotter.hearings.store', $case) }}">@csrf
<label class="form-full">Date and time<input type="datetime-local" name="scheduled_at" required></label>
<label class="form-full">Venue<input name="location" value="Barangay Hall" maxlength="150"></label>
<label class="form-full">Purpose<input name="purpose" maxlength="200" placeholder="Second mediation hearing"></label>
<div class="action-buttons"><button class="btn btn-outline">Schedule</button></div>
</form>
@endcan
</section>
<section class="card panel">
<h2>Settlement</h2>
@if($case->settlement)
<div class="detail-grid">
<div><small>Settled on</small><strong>{{ $case->settlement->settled_at->format('F j, Y') }}</strong></div>
<div><small>Recorded by</small><strong>{{ $case->settlement->recordedBy?->name ?? '—' }}</strong></div>
</div>
<p>{{ $case->settlement->terms }}</p>
<p><a class="btn btn-outline" target="_blank" rel="noopener noreferrer" href="{{ route('staff.blotter.settlement.print', $case) }}">Print Kasunduan (settlement) ↗</a></p>
@elseif($case->isOpen())
<p class="muted">No settlement recorded yet. Recording a settlement closes the case.</p>
@can('blotter.manage')
<form method="POST" action="{{ route('staff.blotter.settlement', $case) }}">@csrf
<label class="form-full">Date of settlement<input type="date" name="settled_at" value="{{ now()->toDateString() }}" required></label>
<label class="form-full">Terms of amicable settlement<textarea name="terms" rows="5" required minlength="10" maxlength="5000" placeholder="Obligations, amounts, deadlines and conditions agreed by the parties."></textarea></label>
<div class="action-buttons"><button class="btn btn-primary" type="submit" onclick="return confirm('Record this settlement and close the case?')">Record settlement</button></div>
</form>
@endcan
@else
<p class="muted">No settlement was recorded; the case was closed another way.</p>
@endif
@can('blotter.manage')
@if(! empty($transitions))
<h3>Change case status</h3>
<form method="POST" action="{{ route('staff.blotter.status', $case) }}">@csrf
<label class="form-full">Next status<select name="status">@foreach($transitions as $status)<option value="{{ $status }}">{{ ucwords(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
<label class="form-full">Reason / note<textarea name="note" rows="2" maxlength="1000" placeholder="Required when dismissing, referring or certifying to court."></textarea></label>
<div class="action-buttons"><button class="btn btn-outline">Update status</button></div>
</form>
@endif
@endcan
</section>
</div>
<section class="card panel">
<h2>Case timeline</h2>
<ol class="timeline">
@foreach($case->statusLogs->sortByDesc('created_at') as $log)
<li><strong>{{ ucwords(str_replace('_', ' ', $log->to_status)) }}</strong><small>{{ $log->created_at->format('M j, Y · g:i A') }}@if($log->user) · {{ $log->user->name }}@endif</small>@if($log->note)<p>{{ $log->note }}</p>@endif</li>
@endforeach
</ol>
</section>
@endsection
