<?php

namespace App\Http\Controllers;

use App\Models\BarangaySetting;
use App\Models\BusinessPermit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicBusinessPermitController extends Controller
{
    public function form(): View
    {
        return view('public.business-permit.form', [
            'barangay' => BarangaySetting::current(),
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:200'],
            'owner_name' => ['required', 'string', 'max:200'],
            'business_address' => ['required', 'string', 'max:1000'],
            'nature_of_business' => ['required', 'string', 'max:200'],
            'capitalization' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
        ]);

        $token = Str::random(48);
        $permit = BusinessPermit::create([
            'reference' => 'BP-'.now()->format('ymd').'-'.strtoupper(Str::random(8)),
            'tracking_token_hash' => hash('sha256', $token),
            'business_name' => $data['business_name'],
            'owner_name' => $data['owner_name'],
            'business_address' => $data['business_address'],
            'nature_of_business' => $data['nature_of_business'],
            'capitalization' => $data['capitalization'] ?? null,
            'status' => 'pending',
            'application_data' => $data,
        ]);

        return redirect()->route('public.business-permit.submitted', $permit->reference)
            ->with('submitted', true);
    }

    public function submitted(string $reference): View
    {
        $permit = BusinessPermit::where('reference', $reference)->firstOrFail();
        return view('public.business-permit.submitted', [
            'permit' => $permit,
            'barangay' => BarangaySetting::current(),
        ]);
    }
}