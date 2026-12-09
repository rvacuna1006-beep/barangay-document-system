<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\BarangaySetting;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $counts = DocumentRequest::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        return view('staff.dashboard', [
            'counts'=>$counts,
            'total'=>DocumentRequest::count(),
            'recent'=>DocumentRequest::with('type')->latest()->limit(8)->get(),
            'barangay'=>BarangaySetting::current(),
            'trend'=>collect(range(6,0))->map(function ($daysAgo) {
                $day=now()->subDays($daysAgo);
                return ['label'=>$day->format('D'), 'date'=>$day->toDateString(), 'count'=>DocumentRequest::whereDate('created_at',$day->toDateString())->count()];
            }),
        ]);
    }

    public function qrCodes(Request $request): View
    {
        $clearanceOnly = $request->query('document') === 'barangay-clearance';
        $query = DocumentType::where('is_active', true)->orderBy('sort_order');
        if ($clearanceOnly) $query->where('slug', 'barangay-clearance');
        return view('staff.qr', [
            'types' => $query->get(),
            'clearanceOnly' => $clearanceOnly,
            'barangay' => BarangaySetting::current(),
        ]);
    }
}
