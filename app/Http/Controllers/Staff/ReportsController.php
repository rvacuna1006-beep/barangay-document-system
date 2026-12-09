<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportsController extends Controller
{
    /** Aggregated operational metrics only: no resident fields or private tracking codes. */
    public function index(Request $request): View
    {
        $data = $request->validate([
            'period' => ['nullable', Rule::in(['7','30','90'])],
        ]);
        $days = (int) ($data['period'] ?? '30');
        $start = now()->startOfDay()->subDays($days - 1);
        $base = DocumentRequest::query()->where('created_at', '>=', $start);
        $byStatus = (clone $base)->selectRaw('status, count(*) AS total')->groupBy('status')->pluck('total', 'status');
        $byType = DocumentType::orderBy('sort_order')->withCount([
            'requests as period_requests_count' => fn($query) => $query->where('created_at','>=',$start),
        ])->get();
        return view('staff.reports', [
            'days' => $days,
            'count' => (clone $base)->count(),
            'byStatus' => $byStatus,
            'byType' => $byType,
            'pendingAged' => DocumentRequest::whereIn('status',['pending','under_review','needs_correction'])
                ->where('created_at','<',now()->subDays(3))->count(),
        ]);
    }
}
