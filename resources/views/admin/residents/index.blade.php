@extends('layouts.staff')
@section('title','Resident registry')
@section('content')
<div class="section-heading"><div><span class="eyebrow">RESIDENT REGISTRY</span><h1>Residents &amp; households</h1><p>Registry of barangay inhabitants with purok/sitio grouping and sector tags. Access is limited to administrators.</p></div>@can('registry.manage')<a class="btn btn-primary" href="{{ route('admin.residents.create') }}">Add resident →</a>@endcan</div>
<div class="stat-grid">
<div class="stat-card"><span>Registered residents</span><strong>{{ $totals['all'] }}</strong><small>All records</small></div>
<div class="stat-card"><span>Households</span><strong>{{ $totals['households'] }}</strong><small><a href="{{ route('admin.households.index') }}">Manage households →</a></small></div>
<div class="stat-card"><span>Senior citizens</span><strong>{{ $totals['seniors'] }}</strong><small>Tagged sector</small></div>
<div class="stat-card"><span>PWD</span><strong>{{ $totals['pwd'] }}</strong><small>Tagged sector</small></div>
<div class="stat-card"><span>Solo parents</span><strong>{{ $totals['solo'] }}</strong><small>Tagged sector</small></div>
</div>
<div class="card panel">
<div class="panel-heading"><h2>Registry</h2><span class="muted">{{ $residents->total() }} matching record(s)</span></div>
<form method="GET" class="filter-row">
<label>Search name<input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="First, middle or last name"></label>
<label>Purok / Sitio<select name="purok"><option value="">All</option>@foreach($puroks as $purok)<option value="{{ $purok->id }}" @selected((string) ($filters['purok'] ?? '') === (string) $purok->id)>{{ $purok->name }}</option>@endforeach</select></label>
<label>Sector<select name="sector"><option value="">All</option>@foreach($sectors as $key => $label)<option value="{{ $key }}" @selected(($filters['sector'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
<label>Residency<select name="status"><option value="">All</option>@foreach($statuses as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label>
<button class="btn btn-primary" type="submit">Apply filters</button>
<a class="btn btn-outline" href="{{ route('admin.residents.index') }}">Clear</a>
</form>
<div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Resident</th><th>Age / Sex</th><th>Purok / Sitio</th><th>Household</th><th>Sector tags</th><th>Residency</th><th></th></tr></thead><tbody>
@forelse($residents as $resident)
<tr>
<td><strong>{{ $resident->fullName() }}</strong><br><small>{{ $resident->is_household_head ? 'Household head' : 'Household member' }}</small></td>
<td>{{ $resident->age() ?? '—' }}@if($resident->sex) · {{ ucfirst($resident->sex) }}@endif</td>
<td>{{ $resident->purok?->name ?? '—' }}</td>
<td class="mono">{{ $resident->household?->household_number ?? '—' }}</td>
<td>@forelse($resident->sectorKeys() as $sector)<small>{{ $sector }}</small>@if(!$loop->last)<br>@endif @empty<span class="muted">—</span>@endforelse</td>
<td><span class="status-pill status-{{ $resident->residency_status === 'active' ? 'released' : 'rejected' }}">{{ ucfirst($resident->residency_status) }}</span></td>
<td><a href="{{ route('admin.residents.show', $resident) }}">Open →</a></td>
</tr>
@empty
<tr><td colspan="7" class="empty-row">No residents match this search.</td></tr>
@endforelse
</tbody></table></div>
<div class="pagination-controls">{{ $residents->links() }}</div>
</div>
<div class="two-column">
<section class="card panel"><h2>Purok &amp; sitio list</h2><div class="table-wrap" role="region" aria-label="Scrollable data table" tabindex="0"><table><thead><tr><th>Name</th><th>Type</th><th>Residents</th></tr></thead><tbody>
@forelse($puroks as $purok)<tr><td>{{ $purok->name }}</td><td>{{ ucfirst($purok->type) }}</td><td>{{ $purok->residents_count }}</td></tr>
@empty<tr><td colspan="3" class="empty-row">No purok or sitio defined yet.</td></tr>@endforelse
</tbody></table></div></section>
@can('registry.manage')<section class="card panel"><h2>Add purok / sitio</h2><p class="muted">Group households by purok or sitio so the registry can be reported per area.</p>
<form method="POST" action="{{ route('admin.puroks.store') }}">@csrf
<label class="form-full">Name<input name="name" value="{{ old('name') }}" required maxlength="100" placeholder="Purok 1"></label>
<label class="form-full">Type<select name="type"><option value="purok">Purok</option><option value="sitio">Sitio</option></select></label>
<label class="form-full">Sort order<input type="number" name="sort_order" min="0" max="999" value="{{ old('sort_order', 0) }}"></label>
<button class="btn btn-outline">Add</button>
</form></section>@endcan
</div>
@endsection
