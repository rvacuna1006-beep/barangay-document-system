<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Claim / Release Slip — {{ $documentRequest->reference }}</title><link rel="stylesheet" href="/css/barangay.css?v=20261015"><style>@page{size:A4;margin:18mm}body{background:#e9ecf4}.print-sheet{background:#fff;max-width:210mm;min-height:250mm;margin:24px auto;padding:22mm 18mm;box-shadow:0 4px 35px #0002;font-family:Georgia,serif;color:#15213a}.print-header{text-align:center;border-bottom:2px solid #182c50;padding-bottom:20px}.print-header h2{margin:0;font-size:22px;letter-spacing:.04em}.print-header p{margin:5px;font-size:13px}.print-title{text-align:center;margin:40px 0 26px;text-decoration:underline;text-underline-offset:6px;font-size:22px;letter-spacing:.05em}.print-details{font-size:15px;line-height:2;margin:24px 0}.print-details p{margin:4px 0}.print-note{font-size:14px;line-height:1.8;margin:22px 0}.balance-warning{border:2px solid #a33;color:#a33;padding:10px;text-align:center;font-weight:bold;margin:18px 0}.signatures{display:flex;gap:50px;justify-content:space-between;margin-top:80px}.signatures div{flex:1;text-align:center}.signatures strong{display:block;border-top:1px solid #333;padding-top:8px;margin-top:42px;font-size:14px}.print-footer{border-top:1px solid #ddd;padding-top:16px;font-size:12px;line-height:1.5;margin-top:50px}.print-toolbar{max-width:930px;margin:20px auto;display:flex;gap:12px;justify-content:space-between;align-items:center}@media print{body{background:#fff}.print-toolbar{display:none}.print-sheet{padding:0;box-shadow:none;margin:0;min-height:auto}}@media screen and (max-width:700px){.print-sheet{padding:30px 20px;min-height:auto}.print-toolbar{padding:0 16px}}</style></head><body>
<div class="print-toolbar"><a href="{{ route('staff.requests.show', $documentRequest) }}" class="btn btn-outline">← Return to request</a><button onclick="window.print()" class="btn btn-primary">Print / Save as PDF</button></div>
<article class="print-sheet">
<div class="print-header"><p>Republic of the Philippines</p><p>{{ $barangay->province ?: 'Province Not Configured' }}</p><p>{{ $barangay->municipality ?: 'City / Municipality Not Configured' }}</p><h2>{{ $barangay->name }}</h2><p>Office of the Punong Barangay</p></div>
<h2 class="print-title">CLAIM / RELEASE SLIP</h2>
<div class="print-details">
<p><strong>Reference:</strong> {{ $documentRequest->reference }}</p>
<p><strong>Document:</strong> {{ $documentRequest->type?->name ?? '—' }}</p>
<p><strong>Claimant:</strong> {{ $documentRequest->applicantName() }}</p>
<p><strong>Control No.:</strong> {{ $issuance?->control_number ?? 'Not issued' }}</p>
<p><strong>OR No.:</strong> {{ $receipts->isNotEmpty() ? $receipts->pluck('receipt_number')->join(', ') : 'No official receipt issued' }}</p>
<p><strong>Assessed fee:</strong> ₱{{ number_format((float) ($assessedFee ?? 0), 2) }}</p>
<p><strong>Paid:</strong> ₱{{ number_format((float) $paidTotal, 2) }}</p>
<p><strong>Outstanding balance:</strong> ₱{{ number_format((float) ($balance ?? 0), 2) }}{{ ($balance ?? 0) <= 0 ? ' (Fully settled)' : ' (Balance outstanding)' }}</p>
<p><strong>Releasing officer:</strong> {{ $issuance?->releasedBy?->name ?? 'Not recorded' }}</p>
<p><strong>Date released:</strong> {{ $documentRequest->released_at?->format('F j, Y g:i A') ?? $issuance?->released_at?->format('F j, Y g:i A') ?? '—' }}</p>
</div>
@if(($balance ?? 0) > 0)
<div class="balance-warning">This document was released while ₱{{ number_format((float) $balance, 2) }} remains outstanding.</div>
@endif
<p class="print-note">This slip confirms that the document described above was released to the claimant through the barangay's official release process. Keep this slip for your records and present it if you need to verify the release.</p>
<div class="signatures"><div><strong>{{ $documentRequest->applicantName() }}</strong>Claimant / received by</div><div><strong>{{ $issuance?->releasedBy?->name ?? 'Releasing officer' }}</strong>Releasing officer</div></div>
<div class="print-footer"><p>Reference {{ $documentRequest->reference }} · Control No. {{ $issuance?->control_number ?? '—' }} · OR {{ $receipts->isNotEmpty() ? $receipts->pluck('receipt_number')->join(', ') : '—' }}</p><p>This claim slip is not a substitute for the released document. Verify the control number through the barangay verification page.</p></div>
</article></body></html>