<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['action' => 'nullable|string|max:100']);
        $query = AuditLog::with(['user:id,name', 'documentRequest:id,reference'])->latest();
        if (!empty($validated['action'])) {
            $query->where('action', $validated['action']);
        }
        return view('admin.audit-logs', [
            'logs' => $query->paginate(25)->withQueryString(),
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'selected' => $validated['action'] ?? '',
        ]);
    }
}
