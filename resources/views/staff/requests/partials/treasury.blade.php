@can('treasury.view')
@php($balance = $assessedFee === null ? null : max(0, $assessedFee - $paidTotal))
<section class="card panel">
<h2>Treasury &amp; payment</h2>
@if($assessedFee === null)
<div class="notice notice-warn">No fee is configured for {{ $documentRequest->type->name }}. Set the fee schedule before collecting payment.</div>
@else
<div class="detail-grid">
<div><small>Assessed fee</small><strong>₱{{ number_format($assessedFee, 2) }}</strong></div>
<div><small>Paid + waived</small><strong>₱{{ number_format($paidTotal, 2) }}</strong></div>
<div><small>Balance</small><strong>{{ $balance > 0 ? '₱'.number_format($balance, 2) : 'Fully settled' }}</strong></div>
</div>
@if($balance > 0 && in_array($documentRequest->status, ['ready_for_release', 'released'], true))
<div class="notice notice-warn">This document was prepared or released while ₱{{ number_format($balance, 2) }} is still outstanding.</div>
@endif
@endif

@if($payments->isNotEmpty())
<h3>Payment history</h3>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Date</th><th>Receipt</th><th>Paid</th><th>Waived</th><th>Method</th><th>Received by</th><th>Status</th></tr></thead><tbody>
@foreach($payments as $payment)
<tr><td>{{ $payment->paid_at?->format('M j, Y g:i A') }}</td><td class="mono">@if($payment->receipt)<a href="{{ route('staff.treasury.receipts.print', $payment->receipt) }}" target="_blank" rel="noopener">{{ $payment->receipt->receipt_number }}</a>@else—@endif</td><td>₱{{ number_format((float) $payment->amount_paid, 2) }}</td><td>₱{{ number_format((float) $payment->waived_amount, 2) }}@if($payment->waiver_basis)<br><small class="muted">{{ ucfirst(str_replace('_', ' ', $payment->waiver_basis)) }}: {{ $payment->waiver_reason }}</small>@endif</td><td>{{ $payment->method ? ($paymentMethods[$payment->method] ?? ucfirst($payment->method)) : '—' }}</td><td>{{ $payment->receiver?->name ?? '—' }}</td><td>@if($payment->isVoided())<span class="status-pill status-rejected">Voided</span><br><small class="muted">{{ $payment->void_reason }}</small>@else<span class="status-pill status-released">Posted</span>@endif
@can('treasury.manage')
@if(! $payment->isVoided())
@php($voidLabel = $payment->receipt ? 'receipt' : 'waiver')
<details><summary class="muted">Void this {{ $voidLabel }}</summary>
<form method="POST" action="{{ route('staff.treasury.payments.void', $payment) }}">@csrf
<label class="form-full">Reason <b>*</b><input name="reason" required minlength="5" maxlength="500" placeholder="Why is this {{ $voidLabel }} being voided?"></label>
<div class="action-buttons"><button class="btn btn-danger" onclick="return confirm('Void this {{ $voidLabel }}? The balance becomes outstanding again.')">Void {{ $voidLabel }}</button></div>
</form>
</details>
@endif
@endcan
</td></tr>
@endforeach
</tbody></table></div>
@endif

@can('treasury.manage')
@if($balance !== null && $balance > 0 && in_array($documentRequest->status, ['approved', 'ready_for_release', 'released'], true))
<h3>Record a payment</h3>
<form method="POST" action="{{ route('staff.treasury.payments.store', $documentRequest) }}">@csrf
<div class="form-grid">
<label>Amount paid (PHP) <b>*</b><input type="number" name="amount_paid" step="0.01" min="0" max="{{ $balance }}" required value="{{ old('amount_paid', number_format($balance, 2, '.', '')) }}"></label>
<label>Payment method<select name="method"><option value="">Not applicable / waiver only</option>@foreach($paymentMethods as $key => $label)<option value="{{ $key }}" @selected(old('method') === $key)>{{ $label }}</option>@endforeach</select></label>
@if($waiverOptions)
<label>Fee waiver from registry sector<select name="waiver_basis"><option value="">No waiver</option>@foreach($waiverOptions as $basis => $percent)<option value="{{ $basis }}" @selected(old('waiver_basis') === $basis)>{{ ucfirst(str_replace('_', ' ', $basis)) }} — {{ $percent }}% waiver</option>@endforeach</select></label>
<label class="form-full">Waiver reason<input name="waiver_reason" maxlength="300" value="{{ old('waiver_reason') }}" placeholder="Required when a waiver is applied: ordinance or sector basis"></label>
@else
<p class="muted">No waiver is available: the request must be linked to a registry resident carrying a senior, PWD or indigent flag (with a configured percentage).</p>
@endif
<label>Reference<input name="reference" maxlength="80" value="{{ old('reference') }}" placeholder="OR / GCash reference if any"></label>
<label class="form-full">Notes<textarea name="notes" rows="2" maxlength="500">{{ old('notes') }}</textarea></label>
</div>
@unless($hasActiveSeries)<div class="notice notice-warn">No active official receipt series exists. Only a 100% waiver can be recorded until the treasurer creates one.</div>@endunless
<div class="action-buttons"><button class="btn btn-primary">Record payment</button></div>
</form>
@endif
@endcan
</section>
@endcan
