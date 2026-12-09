@extends('layouts.staff')
@section('title','Activity log')
@section('content')
<div class="section-heading"><div><span class="eyebrow">ACCOUNTABILITY</span><h1>Activity log</h1><p>Audit staff actions and changes to document processing. Applicant personal details are deliberately excluded.</p></div></div>
<section class="card panel">
<form method="GET" class="filter-row"><label>Action<select name="action"><option value="">All events</option>@foreach($actions as $action)<option value="{{ $action }}" @selected($selected === $action)>{{ ucwords(str_replace('_',' ',$action)) }}</option>@endforeach</select></label><button type="submit" class="btn btn-primary">Filter activity</button><a href="{{ route('admin.audit-logs') }}" class="btn btn-outline">Reset</a></form>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>When</th><th>Staff member</th><th>Action</th><th>Request</th></tr></thead><tbody>
@forelse($logs as $log)<tr><td>{{ $log->created_at?->format('M j, Y g:i A') }}</td><td>{{ $log->user?->name ?? 'System / inactive account' }}</td><td>{{ ucwords(str_replace('_',' ', $log->action)) }}</td><td>@if($log->documentRequest)<a href="{{ route('staff.requests.show',$log->documentRequest) }}">{{ $log->documentRequest->reference }}</a>@else — @endif</td></tr>
@empty<tr><td colspan="4" class="empty-row">No matching audit entries.</td></tr>@endforelse
</tbody></table></div>
<div class="pagination-controls">@if($logs->onFirstPage())<span>First page</span>@else<a class="btn btn-outline" href="{{ $logs->previousPageUrl() }}">← Previous</a>@endif<span>Page {{ $logs->currentPage() }} of {{ $logs->lastPage() }}</span>@if($logs->hasMorePages())<a class="btn btn-outline" href="{{ $logs->nextPageUrl() }}">Next →</a>@else<span>Last page</span>@endif</div>
</section>
@endsection
