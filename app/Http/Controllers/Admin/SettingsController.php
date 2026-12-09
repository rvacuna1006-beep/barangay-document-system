<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BarangaySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.settings', ['barangay' => BarangaySetting::current()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'municipality' => 'nullable|string|max:150',
            'province' => 'nullable|string|max:150',
            'office_address' => 'nullable|string|max:500',
            'signatory_name' => 'nullable|string|max:150',
            'signatory_title' => 'required|string|max:150',
            'privacy_notice' => 'required|string|min:100|max:4000',
        ]);

        $data['accepting_requests'] = $request->boolean('accepting_requests');

        // The public request form processes sensitive personal information.
        // Keep it closed until the barangay has configured its basic details.
        if ($data['accepting_requests']) {
            $errors = [];
            if (trim($data['name']) === 'Barangay Name Not Configured') {
                $errors['name'] = 'Enter the actual barangay name before enabling applications.';
            }
            if (blank($data['signatory_name'] ?? null)) {
                $errors['signatory_name'] = 'Enter the authorized signatory before enabling applications.';
            }
            if (str_contains(strtolower($data['privacy_notice']), 'must be reviewed and customized')) {
                $errors['privacy_notice'] = 'The starter privacy notice is still in place. Replace it with your barangay-approved notice before enabling applications.';
            }
            if ($errors) {
                return back()->withErrors($errors)->withInput();
            }
        }

        $setting = BarangaySetting::firstOrCreate([]);
        $setting->update($data);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'settings_updated',
            'details' => ['public_applications_enabled' => $setting->accepting_requests],
        ]);

        return redirect()->route('admin.settings')
            ->with('success', $setting->accepting_requests
                ? 'Barangay settings saved. Public applications are now ENABLED.'
                : 'Barangay settings saved. Public applications are DISABLED.');
    }
}
