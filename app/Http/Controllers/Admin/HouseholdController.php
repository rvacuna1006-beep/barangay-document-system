<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Household;
use App\Models\Purok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HouseholdController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:120',
            'purok' => 'nullable|integer|exists:puroks,id',
        ]);

        $households = Household::query()->with('purok')->withCount('residents')
            ->when(! empty($filters['q']), function ($query) use ($filters) {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $filters['q']).'%';
                $query->where(function ($inner) use ($like) {
                    $inner->where('household_number', 'like', $like)->orWhere('address', 'like', $like);
                });
            })
            ->when(! empty($filters['purok']), fn ($query) => $query->where('purok_id', $filters['purok']))
            ->orderBy('household_number')
            ->paginate(25)->withQueryString();

        return view('admin.households.index', [
            'households' => $households,
            'filters' => $filters,
            'puroks' => Purok::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'household_number' => 'nullable|string|max:32|unique:households,household_number',
            'purok_id' => 'nullable|integer|exists:puroks,id',
            'address' => 'nullable|string|max:400',
            'notes' => 'nullable|string|max:1000',
        ]);

        $data['household_number'] = trim((string) ($data['household_number'] ?? ''))
            ?: 'HH-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));

        $household = Household::create($data);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'household_created',
            'details' => ['household_id' => $household->id, 'purok_id' => $household->purok_id],
        ]);

        return redirect()->route('admin.households.index')
            ->with('success', 'Household '.$household->household_number.' created.');
    }

    public function show(Household $household): View
    {
        $household->load(['purok', 'residents.purok']);

        return view('admin.households.show', ['household' => $household]);
    }
}
