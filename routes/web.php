<?php

use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\QrAddressController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\HouseholdController;
use App\Http\Controllers\Admin\PrivacyController;
use App\Http\Controllers\Admin\PurokController;
use App\Http\Controllers\Admin\ResidentController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\TemplateController;
use App\Http\Controllers\PublicBusinessPermitController;
use App\Http\Controllers\PublicDocumentController;
use App\Http\Controllers\PublicPrivacyController;
use App\Http\Controllers\VerificationController;
use App\Http\Controllers\Staff\DashboardController;
use App\Http\Controllers\Staff\DocumentRequestController;
use App\Http\Controllers\Staff\ReportsController;
use App\Http\Controllers\Staff\TreasuryController;
use App\Http\Controllers\Staff\WalkInController;
use App\Http\Controllers\Staff\BlotterController;
use App\Http\Controllers\Staff\BusinessPermitController;
use Illuminate\Support\Facades\Route;

// Liveness probe for the platform health check. No auth, no redirect, no DB.
Route::get('/health', fn () => response()->json(['status' => 'ok']))->name('health');

Route::get('/', [PublicDocumentController::class, 'index'])->name('home');
Route::get('/privacy', PublicPrivacyController::class)->name('public.privacy');
// Anyone holding a certificate can confirm it; the short code in the QR is signed.
Route::get('/verify', [VerificationController::class, 'show'])->middleware('throttle:30,1')->name('public.verify.lookup');
Route::get('/verify/{control}', [VerificationController::class, 'show'])->middleware('throttle:30,1')->name('public.verify');
Route::get('/request/{type:slug}', [PublicDocumentController::class, 'form'])->name('public.form');
Route::post('/request/{type:slug}/review', [PublicDocumentController::class, 'saveForReview'])
    ->middleware('throttle:15,1')->name('public.review.store');
Route::get('/request/{type:slug}/review', [PublicDocumentController::class, 'review'])->name('public.review');
Route::post('/request/{type:slug}', [PublicDocumentController::class, 'submit'])
    ->middleware('throttle:15,1')->name('public.submit');
Route::get('/permit/business', [PublicBusinessPermitController::class, 'form'])->name('public.business-permit.form');
Route::post('/permit/business', [PublicBusinessPermitController::class, 'submit'])->middleware('throttle:15,1')->name('public.business-permit.submit');
Route::get('/permit/business/{reference}', [PublicBusinessPermitController::class, 'submitted'])->name('public.business-permit.submitted');
Route::get('/track', [PublicDocumentController::class, 'trackingForm'])->name('public.track');
Route::post('/track', [PublicDocumentController::class, 'trackingLookup'])
    ->middleware('throttle:15,1')->name('public.track.lookup');
Route::get('/track/{reference}/{token}', [PublicDocumentController::class, 'status'])
    ->middleware('throttle:60,1')->name('public.status');
// Only a holder of the private tracking token can submit a corrected application.
Route::get('/track/{reference}/{token}/correct', [PublicDocumentController::class, 'correctionForm'])
    ->middleware('throttle:30,1')->name('public.correction.form');
Route::post('/track/{reference}/{token}/correct/review', [PublicDocumentController::class, 'correctionSaveForReview'])
    ->middleware('throttle:10,1')->name('public.correction.review.store');
Route::get('/track/{reference}/{token}/correct/review', [PublicDocumentController::class, 'correctionReview'])
    ->middleware('throttle:30,1')->name('public.correction.review');
Route::post('/track/{reference}/{token}/correct/submit', [PublicDocumentController::class, 'correctionSubmit'])
    ->middleware('throttle:10,1')->name('public.correction.submit');

Route::middleware(['auth','verified','staff'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('can:requests.view')->group(function () {
        Route::get('/staff/requests', [DocumentRequestController::class, 'index'])->name('staff.requests.index');
        Route::get('/staff/requests-export', [DocumentRequestController::class, 'export'])->name('staff.requests.export');
        Route::get('/staff/requests/{documentRequest}', [DocumentRequestController::class, 'show'])->name('staff.requests.show');
        Route::get('/staff/requests/{documentRequest}/claim-slip', [DocumentRequestController::class, 'claimSlip'])->name('staff.requests.claim-slip');
        Route::get('/staff/requests/{documentRequest}/claim', [DocumentRequestController::class, 'claimSlip'])->name('staff.requests.claim');
        Route::get('/staff/requests/{documentRequest}/release-slip', [DocumentRequestController::class, 'claimSlip'])->name('staff.requests.release-slip');
    });

    Route::middleware('can:requests.manage')->group(function () {
        Route::post('/staff/requests/{documentRequest}/status', [DocumentRequestController::class, 'updateStatus'])->name('staff.requests.status');
        Route::post('/staff/requests/{documentRequest}/prepare', [DocumentRequestController::class, 'prepare'])->name('staff.requests.prepare');
        Route::post('/staff/requests/{documentRequest}/release', [DocumentRequestController::class, 'release'])->name('staff.requests.release');
        Route::get('/staff/requests/{documentRequest}/print', [DocumentRequestController::class, 'print'])->name('staff.requests.print');
        Route::post('/staff/requests/{documentRequest}/void', [DocumentRequestController::class, 'void'])->name('staff.requests.void');
        Route::post('/staff/requests/{documentRequest}/reissue', [DocumentRequestController::class, 'reissue'])->name('staff.requests.reissue');
        Route::post('/staff/requests/{documentRequest}/resident', [DocumentRequestController::class, 'linkResident'])
            ->middleware('can:registry.view')->name('staff.requests.resident');
    });

    // Walk-in counter encoding: staff create a request on behalf of a resident.
    Route::middleware('can:requests.create')->group(function () {
        Route::get('/staff/walk-in', [WalkInController::class, 'create'])->name('staff.walk-in.create');
        Route::post('/staff/walk-in', [WalkInController::class, 'store'])->name('staff.walk-in.store');
    });

    // Katarungang Pambarangay / blotter. Manage routes register first so
    // /staff/blotter/create is never captured by /staff/blotter/{blotterCase}.
    Route::middleware('can:blotter.manage')->prefix('staff/blotter')->name('staff.blotter.')->group(function () {
        Route::get('/create', [BlotterController::class, 'create'])->name('create');
        Route::post('/', [BlotterController::class, 'store'])->name('store');
        Route::post('/{blotterCase}/status', [BlotterController::class, 'updateStatus'])->name('status');
        Route::post('/{blotterCase}/parties', [BlotterController::class, 'storeParty'])->name('parties.store');
        Route::post('/{blotterCase}/hearings', [BlotterController::class, 'storeHearing'])->name('hearings.store');
        Route::patch('/{blotterCase}/hearings/{hearing}', [BlotterController::class, 'updateHearing'])->name('hearings.update');
        Route::post('/{blotterCase}/settlement', [BlotterController::class, 'storeSettlement'])->name('settlement');
        Route::get('/{blotterCase}/summons/{party}', [BlotterController::class, 'summons'])->name('summons');
    });

    Route::middleware('can:blotter.view')->prefix('staff/blotter')->name('staff.blotter.')->group(function () {
        Route::get('/', [BlotterController::class, 'index'])->name('index');
        Route::get('/{blotterCase}/settlement/print', [BlotterController::class, 'printSettlement'])->name('settlement.print');
        Route::get('/{blotterCase}/kasunduan', [BlotterController::class, 'printSettlement'])->name('kasunduan');
        Route::get('/{blotterCase}/settlement', [BlotterController::class, 'printSettlement'])->name('settlement');
        Route::get('/{blotterCase}/hearing-notice', [BlotterController::class, 'printHearingNotice'])->name('hearing-notice');
        Route::get('/{blotterCase}/notice-of-hearing', [BlotterController::class, 'printHearingNotice'])->name('notice-of-hearing');
        Route::get('/{blotterCase}/hearing/notice', [BlotterController::class, 'printHearingNotice'])->name('hearings.notice');
        Route::get('/{blotterCase}/notice', [BlotterController::class, 'printHearingNotice'])->name('notice');
        Route::get('/{blotterCase}', [BlotterController::class, 'show'])->name('show');
    });

    Route::middleware('can:qr.view')->group(function () {
        Route::get('/staff/qr-codes', [DashboardController::class, 'qrCodes'])->name('staff.qr');
    });

    Route::middleware('can:reports.view')->group(function () {
        Route::get('/staff/reports', [ReportsController::class, 'index'])->name('staff.reports');
    });

    // Treasury: fee schedule, official receipts, payments and daily collections.
    Route::middleware('can:treasury.view')->prefix('staff/treasury')->name('staff.treasury.')->group(function () {
        Route::get('/', [TreasuryController::class, 'index'])->name('index');
        Route::get('/daily', [TreasuryController::class, 'daily'])->name('daily');
        Route::get('/report', [TreasuryController::class, 'report'])->name('report');
        Route::get('/export/csv', [TreasuryController::class, 'exportCsv'])->name('export.csv');
        Route::get('/export/pdf', [TreasuryController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/receipts/{receipt}/print', [TreasuryController::class, 'printReceipt'])->name('receipts.print');
    });

    Route::middleware('can:treasury.manage')->prefix('staff/treasury')->name('staff.treasury.')->group(function () {
        Route::get('/fees', [TreasuryController::class, 'fees'])->name('fees');
        Route::post('/fees', [TreasuryController::class, 'storeFee'])->name('fees.store');
        Route::post('/series', [TreasuryController::class, 'storeSeries'])->name('series.store');
        Route::post('/requests/{documentRequest}/payments', [TreasuryController::class, 'recordPayment'])->name('payments.store');
        Route::post('/payments/{payment}/void', [TreasuryController::class, 'voidPayment'])->name('payments.void');
    });

    // Business Permits
    Route::prefix('staff/business-permits')->name('staff.business-permits.')->group(function () {
        Route::middleware('can:permits.view')->group(function () {
            Route::get('/', [BusinessPermitController::class, 'index'])->name('index');
            Route::get('/export', [BusinessPermitController::class, 'export'])->name('export');
            Route::get('/{businessPermit}', [BusinessPermitController::class, 'show'])->name('show');
        });
        Route::middleware('can:permits.manage')->group(function () {
            Route::post('/{businessPermit}/status', [BusinessPermitController::class, 'updateStatus'])->name('status');
            Route::post('/{businessPermit}/prepare', [BusinessPermitController::class, 'prepare'])->name('prepare');
            Route::post('/{businessPermit}/payments', [TreasuryController::class, 'recordPayment'])->name('payments.store');
            Route::get('/{businessPermit}/print', [BusinessPermitController::class, 'print'])->name('print');
        });
    });
});

Route::middleware(['auth','verified','staff'])->prefix('admin')->name('admin.')->group(function () {
    Route::middleware('can:qr.manage')->group(function () {
        Route::post('/qr-address', [QrAddressController::class, 'update'])->name('qr-address.update');
    });

    Route::middleware('can:view-audit')->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs');
    });

    // Data privacy compliance (RA 10173).
    Route::get('/privacy', [PrivacyController::class, 'index'])->middleware('can:privacy.view')->name('privacy');
    Route::middleware('can:privacy.manage')->group(function () {
        Route::post('/privacy/notices', [PrivacyController::class, 'storeNotice'])->name('privacy.notices.store');
        Route::patch('/privacy/notices/{notice}/activate', [PrivacyController::class, 'activateNotice'])->name('privacy.notices.activate');
        Route::post('/privacy/dpo', [PrivacyController::class, 'storeOfficer'])->name('privacy.dpo.store');
        Route::post('/residents/{resident}/privacy-export', [PrivacyController::class, 'exportResident'])->name('privacy.residents.export');
        Route::post('/residents/{resident}/privacy-erase', [PrivacyController::class, 'eraseResident'])->name('privacy.residents.erase');
    });

    Route::middleware('can:manage-settings')->group(function () {
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    });

    Route::middleware('can:manage-templates')->group(function () {
        Route::get('/templates', [TemplateController::class, 'index'])->name('templates');
        Route::post('/templates', [TemplateController::class, 'store'])->name('templates.store');
        Route::put('/templates/{type}', [TemplateController::class, 'update'])->name('templates.update');
        Route::patch('/types/{type}/toggle', [TemplateController::class, 'toggle'])->name('types.toggle');
    });

    Route::middleware('can:manage-users')->group(function () {
        Route::get('/staff', [StaffController::class, 'index'])->name('staff');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::patch('/staff/{user}/toggle', [StaffController::class, 'toggle'])->name('staff.toggle');
    });

    // Resident & household registry (RBI). Encoding routes are registered first so
    // /residents/create is never captured by the /residents/{resident} read route.
    Route::middleware('can:registry.manage')->group(function () {
        Route::get('/residents/create', [ResidentController::class, 'create'])->name('residents.create');
        Route::post('/residents', [ResidentController::class, 'store'])->name('residents.store');
        Route::put('/residents/{resident}', [ResidentController::class, 'update'])->name('residents.update');
        Route::post('/households', [HouseholdController::class, 'store'])->name('households.store');
        Route::post('/puroks', [PurokController::class, 'store'])->name('puroks.store');
    });

    Route::middleware('can:registry.view')->group(function () {
        Route::get('/residents', [ResidentController::class, 'index'])->name('residents.index');
        Route::get('/residents/{resident}', [ResidentController::class, 'show'])->name('residents.show');
        Route::get('/households', [HouseholdController::class, 'index'])->name('households.index');
        Route::get('/households/{household}', [HouseholdController::class, 'show'])->name('households.show');
    });
});

require __DIR__.'/settings.php';
