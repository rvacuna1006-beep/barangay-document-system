<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Summons — {{ $case->case_number }}</title><link rel="stylesheet" href="/css/barangay.css?v=20261015"><style>@page{size:A4;margin:18mm}body{background:#e9ecf4}.print-sheet{background:#fff;max-width:210mm;min-height:275mm;margin:24px auto;padding:24mm 18mm;box-shadow:0 4px 35px #0002;font-family:Georgia,serif;color:#15213a}.print-header{text-align:center;border-bottom:2px solid #182c50;padding-bottom:22px}.print-header h2{margin:0;font-size:23px;letter-spacing:.04em}.print-header p{margin:5px;font-size:13px}.print-title{text-align:center;margin:40px 0 28px;text-decoration:underline;text-underline-offset:6px;font-size:23px;letter-spacing:.06em}.print-body{font-size:15px;line-height:2;text-align:justify}.print-details{font-size:15px;line-height:2;margin:24px 0;border-left:3px solid #182c50;padding-left:16px}.signatory{text-align:center;width:55%;margin:80px 0 25px auto}.signatory strong{display:block;border-bottom:1px solid #333}.print-footer{border-top:1px solid #ddd;padding-top:16px;font-size:12px;line-height:1.5;margin-top:60px}.print-toolbar{max-width:930px;margin:20px auto;display:flex;gap:12px;justify-content:space-between;align-items:center}@media print{body{background:#fff}.print-toolbar{display:none}.print-sheet{padding:0;box-shadow:none;margin:0;min-height:auto}}@media screen and (max-width:700px){.print-sheet{padding:30px 20px;min-height:auto}.print-toolbar{padding:0 16px}}</style></head><body>
<div class="print-toolbar"><a href="{{ route('staff.blotter.show', $case) }}" class="btn btn-outline">← Return to case</a><button onclick="window.print()" class="btn btn-primary">Print / Save as PDF</button></div>
<article class="print-sheet">
<div class="print-header"><p>Republic of the Philippines</p><p>{{ $barangay->province ?: 'Province Not Configured' }}</p><p>{{ $barangay->municipality ?: 'City / Municipality Not Configured' }}</p><h2>{{ $barangay->name }}</h2><p>Office of the Punong Barangay · Katarungang Pambarangay</p></div>
<h2 class="print-title">SUMMONS</h2>
<p class="print-body">To: <strong>{{ $party->name }}</strong><br>{{ $party->address ?: 'Address not recorded in the barangay records' }}</p>
<p class="print-body">You are hereby summoned to appear before the Lupong Tagapamayapa of this Barangay in connection with a complaint docketed as <strong>{{ $case->case_number }}</strong> — {{ $case->subject }}, where you are listed as <strong>{{ $party->role }}</strong>.</p>
<div class="print-details">
@if($hearing)
<p><strong>Date and time:</strong> {{ $hearing->scheduled_at->format('F j, Y \a\t g:i A') }}</p>
<p><strong>Venue:</strong> {{ $hearing->location ?: 'Barangay Hall' }}</p>
<p><strong>Purpose:</strong> {{ $hearing->purpose ?: 'Mediation hearing' }}</p>
@else
<p><strong>Hearing schedule:</strong> Not yet set. Contact the barangay hall for the scheduled mediation date.</p>
@endif
<p><strong>Case subject:</strong> {{ $case->subject }}</p>
@if($case->incident_at)<p><strong>Incident:</strong> {{ $case->incident_at->format('F j, Y g:i A') }}{{ $case->incident_location ? ' · '.$case->incident_location : '' }}</p>@endif
</div>
<p class="print-body">Bring any evidence and witnesses you intend to present. Failure to appear without justifiable cause may be construed as a waiver of your right to present evidence, and the case may proceed in your absence in accordance with the Katarungang Pambarangay Law (RA 7160, Chapter 7).</p>
<div class="signatory"><strong>{{ $barangay->signatory_name ?: 'Authorized signatory not configured' }}</strong><span>{{ $barangay->signatory_title }}</span><p style="font-size:11px">Signature and dry seal required for official service</p></div>
<div class="print-footer"><p>This summons was generated from the barangay blotter and Katarungang Pambarangay records for case {{ $case->case_number }}.</p><p>Confidential. Serve only to the named party through the official barangay process.</p></div>
</article></body></html>
