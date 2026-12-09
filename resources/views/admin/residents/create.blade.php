@extends('layouts.staff')
@section('title','Add resident')
@section('content')
<a class="backlink" href="{{ route('admin.residents.index') }}">← Resident registry</a>
<div class="section-heading"><div><span class="eyebrow">RESIDENT REGISTRY</span><h1>Add resident</h1><p>Encode the resident's details from verified documents or the household profile.</p></div></div>
@if(session('duplicate_resident_id'))
<div class="notice notice-warn" role="alert"><strong>Possible duplicate — nothing was saved.</strong> A resident named {{ session('duplicate_resident_name') }} with the same birth date is already in the registry. <a href="{{ route('admin.residents.show', session('duplicate_resident_id')) }}">Open the existing record →</a></div>
@endif
<form method="POST" action="{{ route('admin.residents.store') }}">@csrf
@include('admin.residents.partials.form', ['requireConsent' => true])
<div class="action-buttons"><button class="btn btn-primary" type="submit">Save resident</button><a class="btn btn-outline" href="{{ route('admin.residents.index') }}">Cancel</a></div>
</form>
@endsection
