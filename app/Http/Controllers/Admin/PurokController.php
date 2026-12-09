<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Purok;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PurokController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:puroks,name',
            'type' => ['required', Rule::in(['purok', 'sitio'])],
            'sort_order' => 'nullable|integer|min:0|max:999',
        ]);

        $purok = Purok::create([
            'name' => trim($data['name']),
            'type' => $data['type'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'purok_created',
            'details' => ['purok_id' => $purok->id, 'type' => $purok->type],
        ]);

        return back()->with('success', $purok->name.' added.');
    }
}
