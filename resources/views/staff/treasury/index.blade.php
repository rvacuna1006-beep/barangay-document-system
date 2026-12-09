@extends('layouts.staff')
@section('title','Treasury')
@section('content')
<div class="section-heading"><div><span class="eyebrow">TREASURY</span><h1>Treasury &amp; collections</h1><p>Fees assessed per service, payments recorded against applications, official receipts and the daily collection summary.</p></div><a class="btn btn-outline" href="{{ route('staff.treasury.daily') }}">Daily collection summary →</a></div>

@if($missingFees->isNotEmpty())
<div class="notice notice-warn"><strong>Services without a fee:</strong> {{ $missingFees->pluck('name')->join(', ') }}. Payments cannot be recorded until a fee is set. @can('treasury.manage')<a href="{{ route('staff.treasury.fees') }}">Set fees →</a>@endcan</div>
@endif

<div class="detail-grid">
<div><small>Collected today</small><strong>₱{{ number_format($summary['collected'], 2) }}</strong></div>
<div><small>Official receipts today</small><strong>{{ $summary['valid_count'] }}</strong></div>
<div><small>Waived today</small><strong>₱{{ number_format($summary['waived'], 2) }}</strong></div>
<div><small>Voided receipts today</small><strong>{{ $summary['voided_count'] }} · ₱{{ number_format($summary['voided_amount'], 2) }}</strong></div>
<div><small>Requests awaiting payment</small><strong>{{ $awaiting->count() }}</strong></div>
</div>

<section class="card panel">
<h2>Awaiting payment</h2>
<p class="muted">Approved, ready and released requests that still carry a balance. Open a request to record a payment or a sector waiver.</p>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Reference</th><th>Applicant</th><th>Service</th><th>Status</th><th>Balance</th><th></th></tr></thead><tbody>
@forelse($awaiting as $request)
<tr><td class="mono">{{ $request->reference }}</td><td>{{ $request->applicantName() }}</td><td>{{ $request->type?->name ?? '—' }}</td><td><span class="status-pill status-{{ $request->status }}">{{ $request->statusLabel() }}</span></td><td>₱{{ number_format(\App\Support\Treasury::balance($request) ?? 0, 2) }}</td><td><a href="{{ route('staff.requests.show', $request) }}">Open →</a></td></tr>
@empty
<tr><td colspan="6" class="empty-row">Every approved request is settled.</td></tr>
@endforelse
</tbody></table></div>
</section>

<section class="card panel">
<h2>Business permits awaiting payment</h2>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Reference</th><th>Business</th><th>Owner</th><th>Status</th><th>Balance</th><th></th></tr></thead><tbody>
@forelse($awaitingPermits as $permit)
<tr><td class="mono">{{ $permit->reference }}</td><td>{{ $permit->business_name }}</td><td>{{ $permit->owner_name }}</td><td><span class="status-pill status-{{ $permit->status }}">{{ $permit->statusLabel() }}</span></td><td>₱{{ number_format(\App\Support\Treasury::balance($permit) ?? 0, 2) }}</td><td><a href="{{ route('staff.business-permits.show', $permit) }}">Open →</a></td></tr>
@empty
<tr><td colspan="6" class="empty-row">Every approved permit is settled.</td></tr>
@endforelse
</tbody></table></div>
</section>

<div class="two-column">
<section class="card panel">
<h2>Official receipt series</h2>
<p class="muted">Numbers are drawn from the active series in order. A series is never renumbered; voided receipts keep their number. Only one series is active at a time: creating a new active series retires the previous book.</p>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Code</th><th>Name</th><th>Next number</th><th>Issued</th><th>Status</th></tr></thead><tbody>
@forelse($series as $row)
<tr><td class="mono">{{ $row->code }}</td><td>{{ $row->name }}</td><td class="mono">{{ $row->formatNumber($row->next_number) }}</td><td>{{ $row->receipts_count }}</td><td>@if($row->is_active)<span class="status-pill status-released">Active</span>@else<span class="status-pill">Inactive</span>@endif</td></tr>
@empty
<tr><td colspan="5" class="empty-row">No receipt series yet.</td></tr>
@endforelse
</tbody></table></div>
@can('treasury.manage')
<details @if($series->isEmpty()) open @endif><summary class="muted">Add a receipt series</summary>
<form method="POST" action="{{ route('staff.treasury.series.store') }}">@csrf
<div class="form-grid">
<label>Series code <b>*</b><input name="code" required maxlength="10" value="{{ old('code') }}" placeholder="A"></label>
<label>Next number <b>*</b><input type="number" name="next_number" required min="1" max="999999" value="{{ old('next_number', 1) }}"></label>
<label>Name <b>*</b><input name="name" required maxlength="80" value="{{ old('name') }}" placeholder="Barangay official receipts 2026"></label>
</div>
<label class="check-row"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))><span>Use this series for new receipts</span></label>
<div class="action-buttons"><button class="btn btn-primary">Create series</button></div>
</form>
</details>
@endcan
</section>

<section class="card panel">
<h2>Fee schedule</h2>
<p class="muted">Each service has a dated fee. The latest fee whose effective date has passed is the one charged, so old prices stay on record.</p>
@can('treasury.manage')<a class="btn btn-outline" href="{{ route('staff.treasury.fees') }}">Manage fee schedule →</a>@else<p class="muted">Ask the treasurer to update fees.</p>@endcan
</section>
</div>
@endsection
