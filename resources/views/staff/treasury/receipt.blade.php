<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Official Receipt — {{ $receipt->receipt_number }}</title><link rel="stylesheet" href="/css/barangay.css?v=20261015"><style>
@page{size:A5 landscape;margin:12mm}
body{background:#e9ecf4}
.print-sheet{position:relative;background:#fff;max-width:200mm;margin:24px auto;padding:16mm 18mm;box-shadow:0 4px 35px #0002;font-family:Georgia,serif;color:#15213a;overflow:hidden}
.print-header{text-align:center;border-bottom:2px solid #182c50;padding-bottom:12px}
.print-header h2{margin:0;font-size:19px;letter-spacing:.04em}
.print-header p{margin:3px;font-size:11px}
.print-title{text-align:center;margin:22px 0 6px;font-size:15px;letter-spacing:.16em;text-transform:uppercase}
.or-number{text-align:center;font-family:"Courier New",monospace;font-size:26px;letter-spacing:.06em;font-weight:bold;margin:4px 0 18px;color:#182c50}
.receipt-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px 26px;font-size:13px;line-height:1.6}
.receipt-grid div{border-bottom:1px dotted #b9c1d1;padding:6px 0}
.receipt-grid small{display:block;font-size:10px;letter-spacing:.09em;text-transform:uppercase;color:#5b6579}
.receipt-grid strong{font-weight:normal;font-size:15px}
.receipt-grid .wide{grid-column:1 / -1}
.receipt-amount{display:flex;justify-content:space-between;align-items:baseline;border:2px solid #182c50;padding:10px 14px;margin:18px 0;font-size:15px}
.receipt-amount strong{font-size:22px}
.receipt-note{font-size:11px;line-height:1.6;color:#3c465c;margin-top:10px}
.signature-row{display:flex;justify-content:space-between;gap:24px;margin-top:34px;font-size:12px}
.signature-row div{flex:1;text-align:center}
.signature-row strong{display:block;border-bottom:1px solid #333;padding-bottom:4px;font-weight:normal}
.void-banner{border:3px solid #a3182b;color:#a3182b;text-align:center;font-weight:bold;padding:10px;margin:14px 0;letter-spacing:.08em}
.void-banner small{display:block;font-weight:normal;letter-spacing:0;margin-top:5px;font-size:11px;color:#5b6579}
.void-stamp{position:absolute;top:38%;left:50%;transform:translate(-50%,-50%) rotate(-18deg);border:6px double #a3182b;color:#a3182b;font-size:74px;letter-spacing:.18em;font-weight:bold;padding:6px 30px;opacity:.22;pointer-events:none}
.print-toolbar{max-width:900px;margin:20px auto;display:flex;gap:12px;justify-content:space-between;align-items:center}
@media print{body{background:#fff}.print-toolbar{display:none}.print-sheet{margin:0;box-shadow:none;max-width:none;padding:0}
.void-stamp,.void-banner{opacity:1;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.print-sheet{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
@media screen and (max-width:700px){.print-sheet{padding:24px 18px}.receipt-grid{grid-template-columns:1fr}.print-toolbar{padding:0 16px}}
</style></head><body>
<div class="print-toolbar"><a href="{{ route('staff.treasury.daily', ['date' => $receipt->issued_at?->toDateString()]) }}" class="btn btn-outline">← Daily collection summary</a><button onclick="window.print()" class="btn btn-primary">Print / Save as PDF</button></div>
@php($payment = $receipt->payment)
@php($request = $payment?->documentRequest)
<article class="print-sheet">
@if($receipt->isVoided())<div class="void-stamp">VOID</div>@endif
<div class="print-header"><p>Republic of the Philippines</p><p>{{ $barangay->province ?: 'Province Not Configured' }}</p><p>{{ $barangay->municipality ?: 'City / Municipality Not Configured' }}</p><h2>{{ $barangay->name }}</h2><p>Office of the Punong Barangay · Treasury</p></div>

<h2 class="print-title">Official Receipt</h2>
<div class="or-number">{{ $receipt->receipt_number }}</div>

@if($receipt->isVoided())
<div class="void-banner">VOID — NOT VALID AS AN OFFICIAL RECEIPT<small>{{ $receipt->void_reason }} · voided {{ $receipt->voided_at?->format('F j, Y g:i A') }}@if($receipt->voidedBy) by {{ $receipt->voidedBy->name }}@endif</small></div>
@endif

<div class="receipt-grid">
<div><small>Received from</small><strong>{{ $receipt->payor_name }}</strong></div>
<div><small>Date of collection</small><strong>{{ $receipt->issued_at?->format('F j, Y g:i A') }}</strong></div>
<div><small>Service</small><strong>{{ $request?->type?->name ?? '—' }}</strong></div>
<div><small>Payment method</small><strong>{{ $payment?->method ? ($methods[$payment->method] ?? ucfirst($payment->method)) : '—' }}</strong></div>
<div><small>Request reference</small><strong>{{ $request?->reference ?? '—' }}</strong></div>
<div><small>Receipt series</small><strong>{{ $receipt->series?->name ?? '—' }} ({{ $receipt->series?->code ?? '—' }})</strong></div>
@if($payment && (float) $payment->waived_amount > 0)
<div class="wide"><small>Fee waiver applied</small><strong>₱{{ number_format((float) $payment->waived_amount, 2) }}@if($payment->waiver_basis) · {{ ucfirst(str_replace('_', ' ', $payment->waiver_basis)) }}@endif{{ $payment->waiver_reason ? ' · '.$payment->waiver_reason : '' }}</strong></div>
@endif
@if($payment?->reference)
<div class="wide"><small>Payment reference</small><strong>{{ $payment->reference }}</strong></div>
@endif
</div>

<div class="receipt-amount"><span>Amount received</span><strong>₱{{ number_format((float) $receipt->amount, 2) }}</strong></div>

@if($receipt->isVoided())
<div class="receipt-note">This receipt has been voided in the barangay records. It remains on file for audit and must not be accepted as proof of payment. A voided amount is excluded from the day's collections.</div>
@else
<div class="receipt-note">This receipt is issued for the amount shown above, collected for the service indicated. Keep this copy for your records.</div>
@endif

<div class="signature-row">
<div><strong>{{ $receipt->issuer?->name ?? 'Issuer not recorded' }}</strong><span>Received and issued by (Collecting Officer)</span></div>
<div><strong>{{ $receipt->payor_name }}</strong><span>Payor / Received by</span></div>
</div>

<div class="signature-row" style="margin-top:18px;font-size:10px;color:#5b6579"><div style="text-align:left"><span>Printed {{ now()->format('F j, Y g:i A') }} · Official receipt {{ $receipt->receipt_number }}</span></div></div>
</article></body></html>
