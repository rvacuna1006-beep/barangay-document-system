@extends('layouts.staff')
@section('title','Daily collection summary')
@section('content')
<a class="backlink" href="{{ route('staff.treasury.index') }}">← Treasury</a>
<div class="section-heading"><div><span class="eyebrow">TREASURY</span><h1>Daily collection summary</h1><p>{{ $summary['date']->format('F j, Y') }} · official receipts issued and payments recorded that day.</p></div><div class="action-buttons"><a class="btn btn-primary" href="{{ route('staff.treasury.report', ['date' => $summary['date']->toDateString()]) }}">Printable Report of Collections and Deposits →</a><a class="btn btn-outline" href="{{ route('staff.treasury.export.csv', ['date' => $summary['date']->toDateString()]) }}">Export CSV ↓</a><a class="btn btn-outline" href="{{ route('staff.treasury.export.pdf', ['date' => $summary['date']->toDateString()]) }}">Export PDF ↓</a></div></div>

<form method="GET" class="filter-row"><label>Collection date<input type="date" name="date" value="{{ $summary['date']->toDateString() }}"></label><button class="btn btn-outline" type="submit">Show</button></form>

<div class="detail-grid">
<div><small>Total collected</small><strong>₱{{ number_format($summary['collected'], 2) }}</strong></div>
<div><small>Official receipts</small><strong>{{ $summary['valid_count'] }}</strong></div>
<div><small>Amount waived</small><strong>₱{{ number_format($summary['waived'], 2) }}</strong></div>
<div><small>Payments recorded</small><strong>{{ $summary['payments_count'] }}</strong></div>
<div><small>Voided receipts</small><strong>{{ $summary['voided_count'] }} · ₱{{ number_format($summary['voided_amount'], 2) }}</strong></div>
</div>

<section class="card panel">
<h2>Collections by method</h2>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Method</th><th>Payments</th><th>Collected</th><th>Waived</th></tr></thead><tbody>
@forelse($summary['by_method'] as $method => $row)
<tr><td>{{ $methods[$method] ?? ($method ?: 'No payment (full waiver)') }}</td><td>{{ $row['count'] }}</td><td>₱{{ number_format($row['paid'], 2) }}</td><td>₱{{ number_format($row['waived'], 2) }}</td></tr>
@empty
<tr><td colspan="4" class="empty-row">No payments recorded on this date.</td></tr>
@endforelse
</tbody></table></div>
</section>

<section class="card panel">
<h2>Official receipts issued</h2>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>OR number</th><th>Time</th><th>Payor</th><th>Service</th><th>Amount</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($summary['receipts'] as $receipt)
<tr><td class="mono">{{ $receipt->receipt_number }}</td><td>{{ $receipt->issued_at?->format('g:i A') }}</td><td>{{ $receipt->payor_name }}</td><td>{{ $receipt->payment?->documentRequest?->type?->name ?? '—' }}</td><td>₱{{ number_format((float) $receipt->amount, 2) }}</td><td>@if($receipt->isVoided())<span class="status-pill status-rejected">Voided</span><br><small class="muted">{{ $receipt->void_reason }}</small>@else<span class="status-pill status-released">Valid</span>@endif</td><td><a href="{{ route('staff.treasury.receipts.print', $receipt) }}" target="_blank" rel="noopener">Print →</a></td></tr>
@empty
<tr><td colspan="7" class="empty-row">No receipts issued on this date.</td></tr>
@endforelse
</tbody></table></div>
<p class="muted">Voided receipts are excluded from the collected total and remain listed for accountability.</p>
</section>
@endsection
