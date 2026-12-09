<?php

namespace App\Http\Controllers;

use App\Models\BarangaySetting;
use App\Support\DocumentVerification;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function show(Request $request, ?string $control = null): View
    {
        $control = $control ?? $request->query('control');
        $code = $request->query('code');

        $result = DocumentVerification::verify(
            is_string($control) ? $control : null,
            is_string($code) ? $code : null,
        );

        $result['issuance']?->loadMissing(['documentRequest.type']);

        return view('public.verify', [
            'status' => $result['status'],
            'issuance' => $result['issuance'],
            'control' => is_string($control) ? $control : null,
            'barangay' => BarangaySetting::current(),
        ]);
    }
}
