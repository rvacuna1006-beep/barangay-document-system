@extends('layouts.staff')
@section('title', 'QR codes')
@section('content')
<div class="section-heading"><div><span class="eyebrow">PUBLIC DOCUMENT ACCESS</span><h1>QR code posters</h1><p>One saved public URL for every staff member. Regenerate a poster only when the tunnel address changes.</p></div><button type="button" class="btn btn-primary print-action" id="qr-print" onclick="window.print()" disabled>Print posters ↗</button></div>
<div class="notice notice-warn print-hide"><strong>Important:</strong> Temporary <code>trycloudflare.com</code> links change when you restart Cloudflare Quick Tunnel. Saving a link keeps it through page refreshes, but it cannot stop a tunnel address from expiring. Use a permanent HTTPS domain before printing long-lived public QR posters.</div>
<section class="card panel print-hide" aria-labelledby="qr-head">
<h2 id="qr-head">Saved public QR address</h2>
<p class="muted">@if($barangay->qr_public_url)Saved across refreshes and shared with all staff: <strong class="mono">{{ $barangay->qr_public_url }}</strong>@else No public URL saved yet. Open this dashboard through your working HTTPS Cloudflare link or enter that link once below.@endif</p>
@if(auth()->user()->can('qr.manage'))
<form action="{{ route('admin.qr-address.update') }}" method="POST" id="qr-address-form" class="qr-address-form">@csrf
@if($clearanceOnly)<input type="hidden" name="document" value="barangay-clearance">@endif
<label class="form-full" for="qr-base-url">Public website address<input id="qr-base-url" type="url" name="qr_public_url" required maxlength="255" spellcheck="false" placeholder="https://your-address.trycloudflare.com" value="{{ old('qr_public_url',$barangay->qr_public_url) }}" data-saved-url="{{ $barangay->qr_public_url }}" autocomplete="url"></label>
<div class="action-buttons"><button class="btn btn-primary" type="submit">Save public URL for everyone</button><button class="btn btn-outline" id="qr-use-current" type="button">Use this site's HTTPS address</button></div></form>
@else
<label class="form-full">Public website address<input id="qr-base-url" type="url" value="{{ $barangay->qr_public_url }}" readonly aria-readonly="true"></label>
<p class="muted">Ask an administrator or the barangay secretary to update the saved public URL after starting a new Cloudflare Quick Tunnel.</p>
@endif
<p id="qr-status" class="muted" role="status" aria-live="polite">For remote access, scan only QR codes with a current HTTPS destination.</p>
<div class="action-buttons"><a class="btn btn-outline" href="{{ route('staff.qr',['document'=>'barangay-clearance'], false) }}">Clearance only</a><a class="btn btn-outline" href="{{ route('staff.qr',[],false) }}">All services</a></div>
</section>
<section class="qr-grid" aria-label="Document QR posters">
@forelse($types as $type)
<article class="card qr-card"><div class="qr-canvas" data-qr-path="{{ route('public.form', $type, false) }}" aria-label="QR code for {{ $type->name }}"><span>Preparing QR…</span></div><h3>{{ $type->name }}</h3><p>Scan to apply online</p><small><a href="#" class="qr-target-link" rel="noopener noreferrer" target="_blank">Preparing address…</a></small></article>
@empty<div class="notice notice-warn">No enabled document services found. The administrator can enable Barangay Clearance under Templates & Services.</div>
@endforelse
</section>
@push('head')
@vite('resources/js/qr.js')
<style>
.qr-canvas img{width:218px;height:218px;max-width:100%;display:block;image-rendering:pixelated}
@media print{.sidebar,.staff-topbar,.print-hide,.print-action{display:none!important}.staff-shell,.staff-main{display:block}.staff-content{padding:0}.qr-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.qr-card{break-inside:avoid;border:1px solid #ccc;box-shadow:none}}
</style>
@endpush
@endsection
