<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Report of Collections and Deposits — {{ $summary['date']->toDateString() }}</title><link rel="stylesheet" href="/css/barangay.css?v=20261015"><style>@page{size:A4;margin:14mm}body{background:#e9ecf4}.print-sheet{background:#fff;max-width:210mm;margin:22px auto;padding:20mm 15mm;box-shadow:0 4px 35px #0002;font-family:Georgia,serif;color:#15213a}.print-header{text-align:center;border-bottom:2px solid #182c50;padding-bottom:18px}.print-header h2{margin:0;font-size:21px;letter-spacing:.04em}.print-header p{margin:4px;font-size:12px}.print-title{text-align:center;margin:30px 0 22px;text-decoration:underline;text-underline-offset:6px;font-size:20px;letter-spacing:.04em}.meta{font-size:13px;line-height:1.8;margin:14px 0 20px}.meta strong{display:inline-block;min-width:160px}.totals{width:100%;border-collapse:collapse;margin:16px 0;font-size:12px}.totals th,.totals td{border:1px solid #ccd3e0;padding:6px;text-align:left}.totals th{background:#f0f3f8}.section{margin-top:22px}.section h3{font-size:14px;margin:0 0 8px;letter-spacing:.03em;text-transform:uppercase}.report-table{width:100%;border-collapse:collapse;font-size:11px}.report-table th,.report-table td{border:1px solid #ccd3e0;padding:5px;vertical-align:top}.report-table th{background:#f0f3f8;text-align:left}.right{text-align:right}.blank{border-bottom:1px solid #333;display:inline-block;min-width:190px}.signatures{display:flex;gap:40px;justify-content:space-between;margin-top:46px}.signatures div{flex:1;text-align:center;font-size:12px}.signatures strong{display:block;border-top:1px solid #333;padding-top:6px;margin-top:36px}.print-toolbar{max-width:930px;margin:18px auto;display:flex;gap:10px;justify-content:space-between;align-items:center}.print-toolbar .actions{display:flex;gap:8px;flex-wrap:wrap}.print-footer{border-top:1px solid #ddd;padding-top:12px;font-size:11px;line-height:1.5;margin-top:36px}@media print{body{background:#fff}.print-toolbar{display:none}.print-sheet{padding:0;box-shadow:none;margin:0;max-width:none}}@media screen and (max-width:700px){.print-sheet{padding:24px 16px}.print-toolbar{padding:0 14px;flex-wrap:wrap}}</style></head><body>
<div class="print-toolbar"><a href="{{ route('staff.treasury.daily', ['date' => $summary['date']->toDateString()]) }}" class="btn btn-outline">← Daily summary</a><div class="actions"><a class="btn btn-outline" href="{{ route('staff.treasury.export.csv', ['date' => $summary['date']->toDateString()]) }}">Export CSV ↓</a><a class="btn btn-outline" href="{{ route('staff.treasury.export.pdf', ['date' => $summary['date']->toDateString()]) }}">Export PDF ↓</a><button onclick="window.print()" class="btn btn-primary">Print / Save as PDF</button></div></div>
<article class="print-sheet">
<div class="print-header"><p>Republic of the Philippines</p><p>{{ $barangay->province ?: 'Province Not Configured' }}</p><p>{{ $barangay->municipality ?: 'City / Municipality Not Configured' }}</p><h2>{{ $barangay->name }}</h2><p>Office of the Punong Barangay · Treasury</p></div>
<h2 class="print-title">REPORT OF COLLECTIONS AND DEPOSITS</h2>
<div class="meta"><p><strong>Collection date:</strong> {{ $summary['date']->format('F j, Y') }}</p><p><strong>Total collected:</strong> ₱{{ number_format($summary['collected'], 2) }}</p><p><strong>Official receipts:</strong> {{ $summary['valid_count'] }} valid · {{ $summary['voided_count'] }} voided (₱{{ number_format($summary['voided_amount'], 2) }})</p><p><strong>Amount waived:</strong> ₱{{ number_format($summary['waived'], 2) }} · <strong>Payments recorded:</strong> {{ $summary['payments_count'] }}</p></div>

<div class="section"><h3>OR series range utilization</h3>
<table class="report-table"><thead><tr><th>Series</th><th>Name</th><th>From OR</th><th>To OR</th><th>Issued</th><th>Valid</th><th>Voided</th><th class="right">Amount</th></tr></thead><tbody>
@forelse($summary['series_usage'] as $row)
<tr><td class="mono">{{ $row['code'] }}</td><td>{{ $row['name'] }}</td><td class="mono">{{ $row['from'] }}</td><td class="mono">{{ $row['to'] }}</td><td>{{ $row['issued'] }}</td><td>{{ $row['valid'] }}</td><td>{{ $row['voided'] }}</td><td class="right">₱{{ number_format($row['amount'], 2) }}</td></tr>
@empty
<tr><td colspan="8" class="muted">No receipts issued on this date.</td></tr>
@endforelse
</tbody></table></div>

<div class="section"><h3>Collections by method</h3>
<table class="report-table"><thead><tr><th>Method</th><th>Payments</th><th class="right">Collected</th><th class="right">Waived</th></tr></thead><tbody>
@forelse($summary['by_method'] as $method => $row)
<tr><td>{{ $methods[$method] ?? ($method ?: 'No payment (full waiver)') }}</td><td>{{ $row['count'] }}</td><td class="right">₱{{ number_format($row['paid'], 2) }}</td><td class="right">₱{{ number_format($row['waived'], 2) }}</td></tr>
@empty
<tr><td colspan="4" class="muted">No payments recorded on this date.</td></tr>
@endforelse
</tbody></table></div>

<div class="section"><h3>Waived-amount register</h3>
<table class="report-table"><thead><tr><th>Payor</th><th>Service</th><th>Basis</th><th>Reason</th><th class="right">Waived</th></tr></thead><tbody>
@forelse($summary['waivers'] as $payment)
<tr><td>{{ $payment->documentRequest?->applicantName() ?? $payment->businessPermit?->owner_name ?? '—' }}</td><td>{{ $payment->documentRequest?->type?->name ?? $payment->businessPermit?->business_name ?? '—' }}</td><td>{{ ucfirst(str_replace('_', ' ', (string) $payment->waiver_basis)) }}</td><td>{{ $payment->waiver_reason ?: '—' }}</td><td class="right">₱{{ number_format((float) $payment->waived_amount, 2) }}</td></tr>
@empty
<tr><td colspan="5" class="muted">No waivers recorded on this date.</td></tr>
@endforelse
</tbody></table></div>

<div class="section"><h3>Official receipts issued</h3>
<table class="report-table"><thead><tr><th>OR number</th><th>Time</th><th>Payor</th><th>Service</th><th>Method</th><th class="right">Amount</th><th>Status</th></tr></thead><tbody>
@forelse($summary['receipts'] as $receipt)
<tr><td class="mono">{{ $receipt->receipt_number }}</td><td>{{ $receipt->issued_at?->format('g:i A') }}</td><td>{{ $receipt->payor_name }}</td><td>{{ $receipt->payment?->documentRequest?->type?->name ?? $receipt->payment?->businessPermit?->business_name ?? '—' }}</td><td>{{ $methods[$receipt->payment?->method] ?? ($receipt->payment?->method ?: '—') }}</td><td class="right">₱{{ number_format((float) $receipt->amount, 2) }}</td><td>@if($receipt->isVoided())Voided — {{ $receipt->void_reason }}@else Valid @endif</td></tr>
@empty
<tr><td colspan="7" class="muted">No receipts issued on this date.</td></tr>
@endforelse
</tbody></table></div>

<div class="section"><h3>Cash-count handover sheet</h3>
<p class="muted">System cash total: <strong>₱{{ number_format($summary['collected'], 2) }}</strong>. Count the physical cash and coins below before signing.</p>
<table class="report-table"><thead><tr><th>Denomination</th><th>Count</th><th class="right">Amount</th></tr></thead><tbody>
@foreach(['₱1,000', '₱500', '₱200', '₱100', '₱50', '₱20', 'Coins'] as $denomination)
<tr><td>{{ $denomination }}</td><td>&nbsp;</td><td>&nbsp;</td></tr>
@endforeach
<tr><td><strong>TOTAL</strong></td><td>&nbsp;</td><td class="right">&nbsp;</td></tr>
</tbody></table></div>

<div class="signatures"><div><strong>{{ auth()->user()->name ?? 'Prepared by' }}</strong>Prepared by / Treasury staff</div><div><strong class="blank">&nbsp;</strong>Received by / Depositing officer</div></div>
<div class="print-footer"><p>Collections and deposits for {{ $summary['date']->format('F j, Y') }}. Voided receipts are excluded from collected amounts but remain listed for accountability.</p><p>Generated {{ now()->format('F j, Y g:i A') }} by {{ auth()->user()->name ?? 'the treasury' }}.</p></div>
</article></body></html>