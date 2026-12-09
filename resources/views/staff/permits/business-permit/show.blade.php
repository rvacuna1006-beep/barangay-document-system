@extends('layouts.staff')
@section('title','Review business permit')
@section('content')
<a class="backlink" href="{{ route('staff.business-permits.index') }}">← All permits</a>
<div class="section-heading"><div><span class="eyebrow">BUSINESS PERMIT {{ $businessPermit->reference }}</span><h1>{{ $businessPermit->business_name }}</h1><p>Submitted {{ $businessPermit->created_at->format('F j, Y \a\t g:i A') }}</p></div><span class="status-pill status-{{ $businessPermit->status }}">{{ $businessPermit->statusLabel() }}</span></div>
<div class="two-column"><section class="card panel"><h2>Business information</h2><p class="muted">These details are encrypted at rest and visible only to authorized staff.</p>@php($data=$businessPermit->application_data)<div class="detail-grid"><div><small>Business Name</small><strong>{{ $businessPermit->business_name }}</strong></div><div><small>Owner Name</small><strong>{{ $businessPermit->owner_name }}</strong></div><div><small>Business Address</small><strong>{{ $businessPermit->business_address }}</strong></div><div><small>Nature of Business</small><strong>{{ $businessPermit->nature_of_business }}</strong></div><div><small>Capitalization</small><strong>{{ $businessPermit->capitalization ? '₱'.number_format($businessPermit->capitalization,2) : '—' }}</strong></div><div><small>Permit Number</small><strong>{{ $businessPermit->permit_number ?? 'Not yet issued' }}</strong></div><div><small>Validity Period</small><strong>{{ $businessPermit->validity_period ?? '—' }}</strong></div></div></section><div class="stack"><section class="card panel"><h2>Staff processing</h2><p class="muted">Verify the business and requirements before approval.</p>
@if(in_array($businessPermit->status,['pending','under_review']))
<form action="{{ route('staff.business-permits.status',$businessPermit) }}" method="POST">@csrf<label class="form-full">Processing note or reason<textarea name="note" rows="3" maxlength="1000" placeholder="Required if rejecting"></textarea></label><div class="action-buttons">
@if($businessPermit->status === 'pending')<button class="btn btn-outline" name="status" value="under_review">Start review</button>@endif
@if($businessPermit->status === 'under_review')<button class="btn btn-primary" name="status" value="approved" onclick="return confirm('Confirm that the application was verified and approved?')">Approve permit</button>@endif
<button class="btn btn-danger" name="status" value="rejected" onclick="return confirm('Reject this permit? A reason is required.')">Reject</button></div></form>
@elseif($businessPermit->status === 'approved')
<form method="POST" action="{{ route('staff.business-permits.prepare',$businessPermit) }}">@csrf<button class="btn btn-primary" type="submit">Issue permit & print →</button></form>
@elseif($businessPermit->status === 'released')<a class="btn btn-outline" target="_blank" rel="noopener" href="{{ route('staff.business-permits.print',$businessPermit) }}">View permit ↗</a><p class="muted">Released {{ $businessPermit->released_at?->format('M j, Y g:i A') }}</p>
@else<p class="muted">No further processing actions are available for this status.</p>@endif
@if(isset($data['rejection_reason']))<div class="notice notice-error"><strong>Rejection reason:</strong> {{ $data['rejection_reason'] }}</div>@endif</section></div></div>
@can('treasury.view')
@php($balance = $assessedFee === null ? null : max(0, $assessedFee - $paidTotal))
<section class="card panel"><h2>Treasury &amp; payment</h2>
@if($assessedFee === null)
<div class="notice notice-warn">No fee is configured for this permit. Set the assessed fee (or fee schedule) before collecting payment.</div>
@else
<div class="detail-grid">
<div><small>Assessed fee</small><strong>₱{{ number_format($assessedFee, 2) }}</strong></div>
<div><small>Paid + waived</small><strong>₱{{ number_format($paidTotal, 2) }}</strong></div>
<div><small>Balance</small><strong>{{ $balance > 0 ? '₱'.number_format($balance, 2) : 'Fully settled' }}</strong></div>
</div>
@if($balance > 0 && in_array($businessPermit->status, ['released'], true))
<div class="notice notice-warn">This permit was released while ₱{{ number_format($balance, 2) }} is still outstanding.</div>
@endif
@endif
@if($payments->isNotEmpty())
<h3>Payment history</h3>
<div class="table-wrap"><table><thead><tr><th>Date</th><th>Receipt</th><th>Paid</th><th>Method</th><th>Received by</th><th>Status</th></tr></thead><tbody>
@foreach($payments as $payment)
<tr><td>{{ $payment->paid_at?->format('M j, Y g:i A') }}</td><td class="mono">@if($payment->receipt)<a href="{{ route('staff.treasury.receipts.print', $payment->receipt) }}" target="_blank" rel="noopener">{{ $payment->receipt->receipt_number }}</a>@else—@endif</td><td>₱{{ number_format((float) $payment->amount_paid, 2) }}</td><td>{{ $payment->method ? ($paymentMethods[$payment->method] ?? ucfirst($payment->method)) : '—' }}</td><td>{{ $payment->receiver?->name ?? '—' }}</td><td>@if($payment->isVoided())<span class="status-pill status-rejected">Voided</span>@else<span class="status-pill status-released">Posted</span>@endif
@can('treasury.manage')
@if(! $payment->isVoided())
<form method="POST" action="{{ route('staff.treasury.payments.void', $payment) }}" style="display:inline">@csrf<input name="reason" required minlength="5" maxlength="500" placeholder="Void reason"><button class="btn btn-danger" type="submit">Void</button></form>
@endif
@endcan
</td></tr>
@endforeach
</tbody></table></div>
@endif
@can('treasury.manage')
@if($balance !== null && $balance > 0 && in_array($businessPermit->status, ['approved', 'released'], true))
<h3>Record a payment</h3>
<form method="POST" action="{{ route('staff.business-permits.payments.store', $businessPermit) }}">@csrf
<div class="form-grid">
<label>Amount paid (PHP) <b>*</b><input type="number" name="amount_paid" step="0.01" min="0" max="{{ $balance }}" required value="{{ old('amount_paid', number_format($balance, 2, '.', '')) }}"></label>
<label>Payment method<select name="method"><option value="">Not applicable / waiver only</option>@foreach($paymentMethods as $key => $label)<option value="{{ $key }}" @selected(old('method') === $key)>{{ $label }}</option>@endforeach</select></label>
<label>Reference<input name="reference" maxlength="80" value="{{ old('reference') }}"></label>
<label class="form-full">Notes<textarea name="notes" rows="2" maxlength="500">{{ old('notes') }}</textarea></label>
</div>
@unless($hasActiveSeries)<div class="notice notice-warn">No active official receipt series exists. Only a 100% waiver can be recorded until the treasurer creates one.</div>@endunless
<div class="action-buttons"><button class="btn btn-primary">Record payment</button></div>
</form>
@endif
@endcan
</section>
@endcan
@endsection