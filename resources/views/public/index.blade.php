@extends('layouts.public')
@section('title','Request documents')
@section('content')
    <div class="hero"><div class="hero-inner"><span class="eyebrow">FAST • ORGANIZED • ACCESSIBLE</span><h1>Barangay documents,<br><em>made easier to request.</em></h1><p>Select the document you need, complete the application on your phone, and receive a reference for tracking. Staff will verify and process your request.</p><div class="hero-actions"><a class="btn btn-primary" href="#services">Browse documents ↓</a><a class="btn btn-outline" href="{{ route('public.track', [], false) }}">Track my request</a></div></div><div class="hero-art"><div class="art-symbol">▦</div><strong>Scan. Submit.<br>Get notified in person.</strong><span>No resident account required</span></div></div>
    <section id="services" class="section-head"><div><span class="eyebrow">AVAILABLE SERVICES</span><h2>What document do you need?</h2><p>Applications are free to submit online. Any lawful fees and eligibility checks are handled by the barangay.</p></div></section>
    <div class="service-grid">
        @forelse($types as $type)
            <article class="service-card"><div class="service-icon">{{ $type->is_printable ? '▤':'▥' }}</div><div><h3>{{ $type->name }}</h3><p>{{ $type->description }}</p></div>@if($barangay->accepting_requests)<a class="service-link" href="{{ route('public.form',$type) }}">Start application <span>→</span></a>@else <span class="muted">Applications temporarily unavailable</span>@endif</article>
        @empty <div class="card">No services are currently available. Contact your barangay hall.</div>
        @endforelse
    </div>
    <section class="section-head"><div><span class="eyebrow">BUSINESS PERMITS</span><h2>Apply for a business permit</h2><p>Businesses operating in the barangay may submit a permit application online.</p></div></section>
    <div class="service-grid"><article class="service-card"><div class="service-icon"> </div><div><h3>Barangay Business Permit</h3><p>Submit a business permit application for barangay verification.</p></div><a class="service-link" href="{{ route('public.business-permit.form') }}">Start application <span>→</span></a></article></div>
    <div class="info-strip"><div><strong>01</strong><span>Choose document</span></div><div><strong>02</strong><span>Submit details</span></div><div><strong>03</strong><span>Staff verification</span></div><div><strong>04</strong><span>Claim when ready</span></div></div>
@endsection
