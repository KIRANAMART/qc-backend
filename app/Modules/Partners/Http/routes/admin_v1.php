<?php

declare(strict_types=1);

use App\Modules\Partners\Http\Controllers\Admin\Applications\ApproveApplicationController;
use App\Modules\Partners\Http\Controllers\Admin\Applications\LinkToDocumentController;
use App\Modules\Partners\Http\Controllers\Admin\Applications\ListApplicationsController;
use App\Modules\Partners\Http\Controllers\Admin\Applications\MarkDocumentController;
use App\Modules\Partners\Http\Controllers\Admin\Applications\RejectApplicationController;
use App\Modules\Partners\Http\Controllers\Admin\Applications\RequestChangesController;
use App\Modules\Partners\Http\Controllers\Admin\Applications\RevealBankAccountController;
use App\Modules\Partners\Http\Controllers\Admin\Applications\ShowApplicationController;
use App\Modules\Partners\Http\Controllers\Admin\Vendors\ListVendorLocationsController;
use App\Modules\Partners\Http\Controllers\Admin\Vendors\ListVendorsController;
use App\Modules\Partners\Http\Controllers\Admin\Vendors\ListVendorStaffController;
use App\Modules\Partners\Http\Controllers\Admin\Vendors\ReactivateVendorController;
use App\Modules\Partners\Http\Controllers\Admin\Vendors\ResendOwnerInviteController;
use App\Modules\Partners\Http\Controllers\Admin\Vendors\RevealVendorBankAccountController;
use App\Modules\Partners\Http\Controllers\Admin\Vendors\ShowVendorController;
use App\Modules\Partners\Http\Controllers\Admin\Vendors\SuspendVendorController;
use App\Modules\Partners\Http\Controllers\Admin\Vendors\UpdateVendorController;
use Illuminate\Support\Facades\Route;

// Vendor applications (KAN-314)  ->  /admin/v1/partners/applications. Vendors apply themselves on the
// vendor portal (KAN-316), so there is no create here.
Route::prefix('partners/applications')->name('partners.applications.')->middleware('auth:staff')->scopeBindings()->group(function (): void {
    Route::get('/', ListApplicationsController::class)->middleware('staff.permission:partners.onboarding.view')->name('index');
    Route::get('{vendor_application}', ShowApplicationController::class)->middleware('staff.permission:partners.onboarding.view')->name('show');

    Route::middleware('staff.permission:partners.onboarding.approve')->group(function (): void {
        Route::patch('{vendor_application}/documents/{document}', MarkDocumentController::class)->name('documents.update');
        Route::post('{vendor_application}/documents/{document}/link', LinkToDocumentController::class)->name('documents.link');
        Route::post('{vendor_application}/reveal-bank-account', RevealBankAccountController::class)->name('reveal-bank-account');
        Route::post('{vendor_application}/request-changes', RequestChangesController::class)->name('request-changes');
        Route::post('{vendor_application}/approve', ApproveApplicationController::class)->name('approve');
        Route::post('{vendor_application}/reject', RejectApplicationController::class)->name('reject');
    });
});

// Vendors (KAN-315)  ->  /admin/v1/partners/vendors. No create (vendors come from approved applications) and no delete.
Route::prefix('partners/vendors')->name('partners.vendors.')->middleware('auth:staff')->group(function (): void {
    Route::middleware('staff.permission:partners.vendors.view')->group(function (): void {
        Route::get('/', ListVendorsController::class)->name('index');
        Route::get('{vendor}', ShowVendorController::class)->name('show');
        Route::get('{vendor}/staff', ListVendorStaffController::class)->name('staff.index');
    });

    Route::get('{vendor}/locations', ListVendorLocationsController::class)->middleware('staff.permission:partners.vendor-locations.view')->name('locations.index');

    Route::middleware('staff.permission:partners.vendors.edit')->group(function (): void {
        Route::patch('{vendor}', UpdateVendorController::class)->name('update');
        Route::post('{vendor}/resend-owner-invite', ResendOwnerInviteController::class)->name('resend-owner-invite');
    });

    Route::middleware('staff.permission:partners.vendors.approve')->group(function (): void {
        Route::post('{vendor}/suspend', SuspendVendorController::class)->name('suspend');
        Route::post('{vendor}/reactivate', ReactivateVendorController::class)->name('reactivate');
    });

    Route::post('{vendor}/reveal-bank-account', RevealVendorBankAccountController::class)->middleware('staff.permission:partners.onboarding.approve')->name('reveal-bank-account');
});
