<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Notice of Hearing — {{ $case->case_number }}</title><link rel="stylesheet" href="/css/barangay.css?v=20261015"><style>@page{size:A4;margin:18mm}body{background:#e9ecf4}.print-sheet{background:#fff;max-width:210mm;min-height:275mm;margin:24px auto;padding:24mm 18mm;box-shadow:0 4px 35px #0002;font-family:Georgia,serif;color:#15213a}.print-header{text-align:center;border-bottom:2px solid #182c50;padding-bottom:22px}.print-header h2{margin:0;font-size:23px;letter-spacing:.04em}.print-header p{margin:5px;font-size:13px}.print-title{text-align:center;margin:40px 0 26px;text-decoration:underline;text-underline-offset:6px;font-size:23px;letter-spacing:.06em}.print-body{font-size:15px;line-height:2;text-align:justify}.print-details{font-size:15px;line-height:2;margin:24px 0;border-left:3px solid #182c50;padding-left:16px}.signatory{text-align:center;width:55%;margin:80px 0 25px auto}.signatory strong{display:block;border-bottom:1px solid #333}.print-footer{border-top:1px solid #ddd;padding-top:16px;font-size:12px;line-height:1.5;margin-top:50px}.print-toolbar{max-width:930px;margin:20px auto;display:flex;gap:12px;justify-content:space-between;align-items:center}@media print{body{background:#fff}.print-toolbar{display:none}.print-sheet{padding:0;box-shadow:none;margin:0;min-height:auto}}@media screen and (max-width:700px){.print-sheet{padding:30px 20px;min-height:auto}.print-toolbar{padding:0 16px}}</style></head><body>
<div class="print-toolbar"><a href="{{ route('staff.blotter.show', $case) }}" class="btn btn-outline">← Return to case</a><button onclick="window.print()" class="btn btn-primary">Print / Save as PDF</button></div>
<article class="print-sheet">
<div class="print-header"><p>Republic of the Philippines</p><p>{{ $barangay->province ?: 'Province Not Configured' }}</p><p>{{ $barangay->municipality ?: 'City / Municipality Not Configured' }}</p><h2>{{ $barangay->name }}</h2><p>Office of the Punong Barangay · Katarungang Pambarangay</p></div>
<h2 class="print-title">NOTICE OF HEARING</h2>
<p class="print-body">To all parties in case <strong>{{ $case->case_number }}</strong> — {{ $case->subject }}:</p>
<div class="print-details">
<p><strong>Case No.:</strong> {{ $case->case_number }}</p>
<p><strong>Subject:</strong> {{ $case->subject }}</p>
<p><strong>Complainant(s):</strong> {{ $case->parties->where('role', 'complainant')->pluck('name')->join(', ') ?: '—' }}</p>
<p><strong>Respondent(s):</strong> {{ $case->parties->where('role', 'respondent')->pluck('name')->join(', ') ?: '—' }}</p>
</div>
<p class="print-body">You are hereby notified that a hearing/mediation for the above-captioned case has been set as follows:</p>
<div class="print-details">
<p><strong>Date and time:</strong> {{ $hearing->scheduled_at?->format('F j, Y \\a\\t g:i A') }}</p>
<p><strong>Venue:</strong> {{ $hearing->location ?: 'Barangay Hall' }}</p>
<p><strong>Purpose:</strong> {{ $hearing->purpose ?: 'Mediation hearing' }}</p>
@if($hearing->mediator)<p><strong>Mediator:</strong> {{ $hearing->mediator->name }}</p>@endif
</div>
<p class="print-body">Please attend the hearing with any evidence and witnesses you intend to present. Failure to appear without justifiable cause may be construed as a waiver of your right to present evidence, and the case may proceed in your absence in accordance with the Katarungang Pambarangay Law (RA 7160, Chapter 7).</p>
<div class="signatory"><strong>{{ $barangay->signatory_name ?: 'Authorized signatory not configured' }}</strong><span>{{ $barangay->signatory_title }}</span><p style="font-size:11px">Signature and dry seal required for official service</p></div>
<div class="print-footer"><p>Case {{ $case->case_number }} · Hearing {{ $hearing->scheduled_at?->format('F j, Y g:i A') }} · {{ $hearing->status }}</p><p>Confidential. Serve only to the named parties through the official barangay process.</p></div>
</article></body></html>