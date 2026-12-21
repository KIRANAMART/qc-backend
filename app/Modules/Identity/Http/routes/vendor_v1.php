<?php

declare(strict_types=1);

use App\Modules\Identity\Http\Controllers\Vendor\Auth\ForgotPasswordController;
use App\Modules\Identity\Http\Controllers\Vendor\Auth\LoginController;
use App\Modules\Identity\Http\Controllers\Vendor\Auth\LogoutController;
use App\Modules\Identity\Http\Controllers\Vendor\Auth\RefreshTokenController;
use App\Modules\Identity\Http\Controllers\Vendor\Auth\ResetPasswordController;
use App\Modules\Identity\Http\Controllers\Vendor\Auth\ShowCurrentVendorUserController;
use App\Modules\Identity\Http\Controllers\Vendor\Staff\CreateVendorStaffController;
use App\Modules\Identity\Http\Controllers\Vendor\Staff\DeactivateVendorStaffController;
use App\Modules\Identity\Http\Controllers\Vendor\Staff\ListVendorStaffController;
use App\Modules\Identity\Http\Controllers\Vendor\Staff\ReactivateVendorStaffController;
use App\Modules\Identity\Http\Controllers\Vendor\Staff\ShowVendorStaffController;
use App\Modules\Identity\Http\Controllers\Vendor\Staff\UpdateVendorStaffController;
use Illuminate\Support\Facades\Route;

// Vendor login and session (KAN-163)  ->  /vendor/v1/auth/...
Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('login', LoginController::class)->middleware('throttle:auth.login')->name('login');
    Route::post('refresh', RefreshTokenController::class)->name('refresh');
    Route::post('password/forgot', ForgotPasswordController::class)->middleware('throttle:auth.password')->name('password.forgot');
    Route::post('password/reset', ResetPasswordController::class)->middleware('throttle:auth.password')->name('password.reset');

    Route::middleware('auth:vendor')->group(function (): void {
        Route::post('logout', LogoutController::class)->name('logout');
        Route::get('me', ShowCurrentVendorUserController::class)->name('me');
    });
});

// Vendor staff (KAN-163)  ->  /vendor/v1/access/staff/...
// staff.view: owner + manager. staff.manage: owner only. Records of another vendor answer 404.
Route::prefix('access/staff')->name('access.staff.')->middleware('auth:vendor')->group(function (): void {
    Route::get('/', ListVendorStaffController::class)->middleware('vendor.permission:staff.view')->name('index');
    Route::post('/', CreateVendorStaffController::class)->middleware('vendor.permission:staff.manage')->name('store');
    Route::get('{vendor_user}', ShowVendorStaffController::class)->middleware('vendor.permission:staff.view')->name('show');
    Route::patch('{vendor_user}', UpdateVendorStaffController::class)->middleware('vendor.permission:staff.manage')->name('update');
    Route::post('{vendor_user}/deactivate', DeactivateVendorStaffController::class)->middleware('vendor.permission:staff.manage')->name('deactivate');
    Route::post('{vendor_user}/reactivate', ReactivateVendorStaffController::class)->middleware('vendor.permission:staff.manage')->name('reactivate');
});
