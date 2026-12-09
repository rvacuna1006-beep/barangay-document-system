<?php

namespace App\Http\Controllers;

use App\Models\BarangaySetting;
use App\Models\DataProtectionOfficer;
use App\Models\PrivacyNoticeVersion;
use Illuminate\View\View;

class PublicPrivacyController extends Controller
{
    public function __invoke(): View
    {
        return view('public.privacy', [
            'barangay' => BarangaySetting::current(),
            'notice' => PrivacyNoticeVersion::current(),
            'officer' => DataProtectionOfficer::current(),
            'retention' => config('privacy'),
        ]);
    }
}
