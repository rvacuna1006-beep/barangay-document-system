@extends('layouts.public')
@section('title','Privacy notice')
@section('content')
<div class="narrow">
<div class="page-heading"><span class="eyebrow">DATA PRIVACY · RA 10173</span><h1>Privacy notice</h1><p>How {{ $barangay->name ?? 'the barangay' }} collects, uses, keeps and disposes of your personal information.</p></div>

<div class="card panel">
@if($notice)
<p class="muted">Version <strong>{{ $notice->version }}</strong> · effective {{ $notice->effective_at->format('F j, Y') }}</p>
<div class="privacy-box">{{ $notice->body }}</div>
@else
<div class="privacy-box">{{ $barangay->privacy_notice }}</div>
@endif
</div>

<div class="card panel">
<h2>Your rights as a data subject</h2>
<p>Under the Data Privacy Act of 2012 you have the right to be informed, to object, to access, to rectify, to erase or block, to damages, to data portability, and to file a complaint with the National Privacy Commission.</p>
<ul>
<li><strong>Access or a copy of your data</strong> — ask the barangay hall; staff will produce a machine-readable export from your resident record.</li>
<li><strong>Correction</strong> — request a correction at the barangay hall; corrections are recorded in the activity log.</li>
<li><strong>Erasure or blocking</strong> — the registry record can be erased, but records that the barangay must keep by law (for example released certificates and blotter cases) are retained and limited to what the law requires.</li>
<li><strong>Objection or withdrawal of consent</strong> — tell the DPO; processing that relies only on consent stops, without affecting completed issuances.</li>
</ul>
</div>

<div class="card panel">
<h2>How long your data is kept</h2>
<table>
<thead><tr><th>Record</th><th>Retention</th><th>Afterwards</th></tr></thead>
<tbody>
<tr><td>Released document requests</td><td>{{ $retention['released_request_years'] }} years</td><td>Personal data anonymized; issuance metadata kept</td></tr>
<tr><td>Rejected or voided requests</td><td>{{ $retention['closed_request_months'] }} months</td><td>Deleted</td></tr>
<tr><td>Consent records</td><td>{{ $retention['consent_years'] }} years</td><td>Deleted</td></tr>
<tr><td>Activity log</td><td>{{ $retention['audit_log_years'] }} years</td><td>Deleted</td></tr>
<tr><td>Blotter / Katarungang Pambarangay</td><td>Legal records</td><td>Retained under legal obligation</td></tr>
</tbody>
</table>
</div>

<div class="card panel">
<h2>Data Protection Officer</h2>
@if($officer)
<p><strong>{{ $officer->name }}</strong><br>{{ $officer->title }}<br>
Email: <a href="mailto:{{ $officer->email }}">{{ $officer->email }}</a>@if($officer->phone)<br>Telephone: {{ $officer->phone }}@endif</p>
<p class="muted">Designated {{ $officer->designated_at->format('F j, Y') }}. Contact the DPO for access, correction, erasure, objection or any privacy concern, or to withdraw consent.</p>
@else
<p class="muted">The barangay has not yet published its Data Protection Officer's contact details. Please raise privacy concerns with the barangay secretary, who will forward them to the designated officer.</p>
@endif
<p class="muted">Response target: within {{ $retention['dsar_response_days'] }} days. You may also complain to the National Privacy Commission at <span class="mono">privacy.gov.ph</span>.</p>
</div>

<p class="muted"><a href="{{ route('home', [], false) }}">← Back to services</a></p>
</div>
@endsection
