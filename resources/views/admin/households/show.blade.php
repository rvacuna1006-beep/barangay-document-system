@extends('layouts.staff')
@section('title','Household')
@section('content')
<a class="backlink" href="{{ route('admin.households.index') }}">← Households</a>
<div class="section-heading"><div><span class="eyebrow">HOUSEHOLD</span><h1>{{ $household->household_number }}</h1><p>{{ $household->purok?->name ?? 'Purok not recorded' }}{{ $household->address ? ' · '.$household->address : '' }}</p></div><span class="status-pill">{{ $household->residents->count() }} member(s)</span></div>
<div class="two-column">
<section class="card panel">
<h2>Members</h2>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Name</th><th>Age</th><th>Role</th><th></th></tr></thead><tbody>
@forelse($household->residents->sortByDesc('is_household_head') as $resident)
<tr><td>{{ $resident->fullName() }}</td><td>{{ $resident->age() ?? '—' }}</td><td>{{ $resident->is_household_head ? 'Head' : 'Member' }}</td><td><a href="{{ route('admin.residents.show', $resident) }}">Open →</a></td></tr>
@empty
<tr><td colspan="4" class="empty-row">No residents linked to this household yet.</td></tr>
@endforelse
</tbody></table></div>
</section>
<section class="card panel">
<h2>Household notes</h2>
<p class="muted">{{ $household->notes ?: 'No notes recorded.' }}</p>
@can('registry.manage')<a class="btn btn-outline" href="{{ route('admin.residents.create') }}">Add a resident →</a>@endcan
</section>
</div>
@endsection
