@extends('layouts.staff')
@section('title','Households')
@section('content')
<a class="backlink" href="{{ route('admin.residents.index') }}">← Resident registry</a>
<div class="section-heading"><div><span class="eyebrow">RESIDENT REGISTRY</span><h1>Households</h1><p>Group residents into households for profiling, sector reporting and relief distribution.</p></div></div>
<div class="two-column">
<section class="card panel">
<h2>Household list</h2>
<form method="GET" class="filter-row">
<label>Search<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Number or address"></label>
<label>Purok / Sitio<select name="purok"><option value="">All</option>@foreach($puroks as $purok)<option value="{{ $purok->id }}" @selected((string) ($filters['purok'] ?? '') === (string) $purok->id)>{{ $purok->name }}</option>@endforeach</select></label>
<button class="btn btn-primary" type="submit">Filter</button>
<a class="btn btn-outline" href="{{ route('admin.households.index') }}">Clear</a>
</form>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Number</th><th>Purok / Sitio</th><th>Address</th><th>Members</th><th></th></tr></thead><tbody>
@forelse($households as $household)
<tr><td class="mono">{{ $household->household_number }}</td><td>{{ $household->purok?->name ?? '—' }}</td><td>{{ $household->address ?? '—' }}</td><td>{{ $household->residents_count }}</td><td><a href="{{ route('admin.households.show', $household) }}">Open →</a></td></tr>
@empty
<tr><td colspan="5" class="empty-row">No households recorded yet.</td></tr>
@endforelse
</tbody></table></div>
<div class="pagination-controls">{{ $households->links() }}</div>
</section>
@can('registry.manage')
<section class="card panel">
<h2>Add household</h2>
<p class="muted">Leave the number blank to generate one automatically.</p>
<form method="POST" action="{{ route('admin.households.store') }}">@csrf
<label class="form-full">Household number<input name="household_number" value="{{ old('household_number') }}" maxlength="32" placeholder="HH-2026-0001"></label>
<label class="form-full">Purok / Sitio<select name="purok_id"><option value="">Not recorded</option>@foreach($puroks as $purok)<option value="{{ $purok->id }}" @selected((string) old('purok_id') === (string) $purok->id)>{{ $purok->name }}</option>@endforeach</select></label>
<label class="form-full">Address<input name="address" value="{{ old('address') }}" maxlength="400"></label>
<label class="form-full">Notes<textarea name="notes" rows="3" maxlength="1000">{{ old('notes') }}</textarea></label>
<button class="btn btn-primary">Create household</button>
</form>
</section>
@endcan
</div>
@endsection
