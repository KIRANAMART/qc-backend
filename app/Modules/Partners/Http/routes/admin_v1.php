<?php

declare(strict_types=1);

use App\Modules\Partners\Http\Controllers\Admin\Applications\ApproveApplicationController;
use App\Modules\Partners\Http\Controllers\Admin\Applications\ListApplicationsController;
use App\Modules\Partners\Http\Controllers\Admin\Applications\MarkDocumentController;
use App\Modules\Partners\Http\Controllers\Admin\Applications\RejectApplicationController;
use App\Modules\Partners\Http\Controllers\Admin\Applications\RequestChangesController;
use App\Modules\Partners\Http\Controllers\Admin\Applications\RevealBankAccountController;
use App\Modules\Partners\Http\Controllers\Admin\Applications\ShowApplicationController;
use Illuminate\Support\Facades\Route;

// Vendor applications (KAN-314)  ->  /admin/v1/partners/applications. Vendors apply themselves on the
// vendor portal (KAN-316), so there is no create here.
Route::prefix('partners/applications')->name('partners.applications.')->middleware('auth:staff')->scopeBindings()->group(function (): void {
    Route::get('/', ListApplicationsController::class)->middleware('staff.permission:partners.onboarding.view')->name('index');
    Route::get('{vendor_application}', ShowApplicationController::class)->middleware('staff.permission:partners.onboarding.view')->name('show');

    Route::middleware('staff.permission:partners.onboarding.approve')->group(function (): void {
        Route::patch('{vendor_application}/documents/{document}', MarkDocumentController::class)->name('documents.update');
        Route::post('{vendor_application}/reveal-bank-account', RevealBankAccountController::class)->name('reveal-bank-account');
        Route::post('{vendor_application}/request-changes', RequestChangesController::class)->name('request-changes');
        Route::post('{vendor_application}/approve', ApproveApplicationController::class)->name('approve');
        Route::post('{vendor_application}/reject', RejectApplicationController::class)->name('reject');
    });
});
