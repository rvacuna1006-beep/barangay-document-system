<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BarangaySetting;
use App\Support\PublicBaseUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class QrAddressController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $values = $request->validate([
            'qr_public_url' => ['required', 'string', 'max:255'],
            'document' => ['nullable','in:barangay-clearance'],
        ]);
        $origin = PublicBaseUrl::normalize($values['qr_public_url']);
        BarangaySetting::firstOrCreate([])->update(['qr_public_url' => $origin]);
        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'qr_public_url_updated',
            'details' => ['host' => parse_url($origin, PHP_URL_HOST)],
        ]);
        return redirect()->to(route('staff.qr', array_filter(['document' => $values['document'] ?? null]), false))
            ->with('success', 'Public QR address saved for all staff. Refreshing will keep this link.');
    }
}
