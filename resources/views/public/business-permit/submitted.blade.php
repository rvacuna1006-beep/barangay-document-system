@extends('layouts.public')
@section('title','Application submitted')
@section('content')
<div class="section-head"><div><span class="eyebrow">BUSINESS PERMIT</span><h2>Application submitted</h2></div></div>
<div class="card panel">
<p>Your business permit application has been received. Reference: <strong class="mono">{{ $permit->reference }}</strong></p>
<p class="muted">Staff will verify and process your application. Keep this reference for follow-up.</p>
</div>
@endsection