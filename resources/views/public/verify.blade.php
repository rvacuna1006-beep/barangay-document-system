@extends('layouts.public')
@section('title','Verify a document')
@section('content')
<div class="narrow">
<div class="page-heading"><span class="eyebrow">DOCUMENT VERIFICATION</span><h1>Verify a barangay certificate</h1><p>Scan the QR code printed on the certificate, or type its control number and verification code.</p></div>

@if($status === 'valid' && $issuance)
<div class="card panel">
<div class="notice notice-success"><strong>This document is valid.</strong> The control number is recorded by the barangay and has not been voided.</div>
<div class="detail-grid">
<div><small>Control number</small><strong class="mono">{{ $issuance->control_number }}</strong></div>
<div><small>Document</small><strong>{{ $issuance->documentRequest?->type?->name ?? 'Barangay document' }}</strong></div>
<div><small>Issued to</small><strong>{{ \App\Support\DocumentVerification::maskName($issuance->documentRequest?->applicantName() ?? '') }}</strong></div>
<div><small>Prepared</small><strong>{{ $issuance->printed_at?->format('F j, Y') ?? '—' }}</strong></div>
<div><small>Released</small><strong>{{ $issuance->released_at?->format('F j, Y') ?? 'Not yet recorded as released' }}</strong></div>
</div>
<p class="muted">This page confirms the barangay's record. It does not replace the signed copy or prove that the holder is the named person.</p>
</div>

@elseif($status === 'voided' && $issuance)
<div class="card panel">
<div class="notice notice-warn"><strong>This document was voided.</strong> It is not valid and must not be honoured. A replacement may have been issued under a different control number — contact the barangay hall.</div>
<div class="detail-grid">
<div><small>Control number</small><strong class="mono">{{ $issuance->control_number }}</strong></div>
<div><small>Document</small><strong>{{ $issuance->documentRequest?->type?->name ?? 'Barangay document' }}</strong></div>
<div><small>Voided</small><strong>{{ $issuance->voided_at?->format('F j, Y') ?? '—' }}</strong></div>
</div>
@if($issuance->supersededBy?->control_number)<p class="muted">This copy was replaced by control number <span class="mono">{{ $issuance->supersededBy->control_number }}</span>. Verify that replacement instead.</p>@endif
</div>

@elseif($status === 'unverified')
<div class="card panel">
<div class="notice notice-warn"><strong>This control number could not be verified.</strong> The number exists, but the verification code is missing or does not match. Scan the QR code on the certificate, or type the code printed beside it.</div>
</div>

@elseif($status === 'unknown')
<div class="card panel">
<div class="notice notice-warn"><strong>No document matches that control number.</strong> Check the number as printed, or ask the barangay hall to confirm the certificate's authenticity.</div>
</div>
@endif

<div class="card panel">
<h2>{{ $status === 'lookup' ? 'Enter the certificate details' : 'Verify another document' }}</h2>
<form method="GET" action="{{ route('public.verify.lookup') }}">
<div class="form-grid">
<label>Control number <b>*</b><input name="control" required maxlength="40" value="{{ $status === 'lookup' ? '' : $control }}" placeholder="BRG-2026-000001" autocomplete="off"></label>
<label>Verification code <b>*</b><input name="code" required maxlength="12" placeholder="12 characters beside the QR" autocomplete="off"></label>
</div>
<div class="action-buttons"><button class="btn btn-primary">Verify document</button></div>
</form>
<p class="muted">Both values are printed on the certificate. A certificate without a control number and QR code was not produced by this system.</p>
</div>

<p class="muted"><a href="{{ route('home', [], false) }}">← Back to services</a></p>
</div>
@endsection
