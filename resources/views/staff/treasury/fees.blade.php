@extends('layouts.staff')
@section('title','Fee schedule')
@section('content')
<a class="backlink" href="{{ route('staff.treasury.index') }}">← Treasury</a>
<div class="section-heading"><div><span class="eyebrow">TREASURY</span><h1>Fee schedule</h1><p>Set the amount charged per service with the date it takes effect. Historical amounts remain visible and are never overwritten.</p></div></div>

<div class="stack">
@foreach($types as $type)
@php($current = \App\Support\Treasury::feeFor($type))
<section class="card panel">
<div class="panel-heading"><div><h2>{{ $type->name }}</h2><p class="muted">/{{ $type->slug }} · {{ $type->is_active ? 'Requestable' : 'Disabled' }}</p></div><span class="status-pill {{ $current === null ? 'status-rejected' : 'status-released' }}">{{ $current === null ? 'No fee set' : '₱'.number_format($current, 2) }}</span></div>
<form method="POST" action="{{ route('staff.treasury.fees.store') }}">@csrf
<input type="hidden" name="document_type_id" value="{{ $type->id }}">
<div class="form-grid">
<label>Amount (PHP) <b>*</b><input type="number" name="amount" step="0.01" min="0" max="100000" required value="{{ old('document_type_id') == $type->id ? old('amount') : '' }}" placeholder="{{ $current === null ? 'e.g. 50.00' : number_format($current, 2, '.', '') }}"></label>
<label>Effective from <b>*</b><input type="date" name="effective_from" required value="{{ old('document_type_id') == $type->id ? old('effective_from') : now()->toDateString() }}"></label>
<label>Notes<input name="notes" maxlength="300" value="{{ old('document_type_id') == $type->id ? old('notes') : '' }}" placeholder="Ordinance or resolution reference"></label>
</div>
<div class="action-buttons"><button class="btn btn-outline">Save fee</button></div>
</form>
@if($type->fees->isNotEmpty())
<details><summary class="muted">Fee history ({{ $type->fees->count() }})</summary>
<ul>@foreach($type->fees as $fee)<li>₱{{ number_format((float) $fee->amount, 2) }} from {{ $fee->effective_from->format('F j, Y') }}@if($fee->notes) · {{ $fee->notes }}@endif</li>@endforeach</ul>
</details>
@endif
</section>
@endforeach
</div>
@endsection
