@extends('layouts.staff')
@section('title','Blotter & KP cases')
@section('content')
<div class="section-heading"><div><span class="eyebrow">KATARUNGANG PAMBARANGAY</span><h1>Blotter &amp; cases</h1><p>Restricted record of complaints, mediation hearings and amicable settlements.</p></div>@can('blotter.manage')<a class="btn btn-primary" href="{{ route('staff.blotter.create') }}">File a case →</a>@endcan</div>
<div class="notice notice-warn"><strong>Confidential records.</strong> Blotter and Katarungang Pambarangay entries contain sensitive personal information. Print or share only through the official process.</div>
<div class="stat-grid">
<div class="stat-card"><span>Docketed</span><strong>{{ $counts['filed'] }}</strong><small>Awaiting mediation</small></div>
<div class="stat-card"><span>Under mediation</span><strong>{{ $counts['mediation'] }}</strong><small>Active hearings</small></div>
<div class="stat-card"><span>Settled</span><strong>{{ $counts['settled'] }}</strong><small>Amicable settlements</small></div>
<div class="stat-card"><span>Otherwise closed</span><strong>{{ $counts['dismissed'] }}</strong><small>Dismissed, referred or certified</small></div>
</div>
<div class="card panel">
<form method="GET" class="filter-row">
<label>Search<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Case number, subject or party"></label>
<label>Status<select name="status"><option value="">All</option>@foreach($statuses as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucwords(str_replace('_', ' ', $status)) }}</option>@endforeach</select></label>
<label>From date<input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
<label>To date<input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
<button class="btn btn-primary" type="submit">Apply filters</button>
<a class="btn btn-outline" href="{{ route('staff.blotter.index') }}">Clear</a>
</form>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Case</th><th>Subject</th><th>Parties</th><th>Filed</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($cases as $case)
<tr>
<td class="mono">{{ $case->case_number }}</td>
<td>{{ $case->subject }}</td>
<td><small>Complainant: {{ $case->parties->where('role', 'complainant')->map->maskedName()->join(', ') ?: '—' }}</small><br><small>Respondent: {{ $case->parties->where('role', 'respondent')->map->maskedName()->join(', ') ?: '—' }}</small></td>
<td>{{ $case->created_at->format('M j, Y') }}</td>
<td><span class="status-pill status-{{ $case->isOpen() ? 'pending' : 'released' }}">{{ $case->statusLabel() }}</span></td>
<td><a href="{{ route('staff.blotter.show', $case) }}">Open →</a></td>
</tr>
@empty
<tr><td colspan="6" class="empty-row">No cases match this filter.</td></tr>
@endforelse
</tbody></table></div>
<div class="pagination-controls">{{ $cases->links() }}</div>
</div>
@endsection
