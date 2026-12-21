<?php

declare(strict_types=1);

use App\Modules\Identity\Http\Controllers\Admin\Auth\ForgotPasswordController;
use App\Modules\Identity\Http\Controllers\Admin\Auth\LoginController;
use App\Modules\Identity\Http\Controllers\Admin\Auth\LogoutController;
use App\Modules\Identity\Http\Controllers\Admin\Auth\RefreshTokenController;
use App\Modules\Identity\Http\Controllers\Admin\Auth\ResetPasswordController;
use App\Modules\Identity\Http\Controllers\Admin\Auth\ShowCurrentStaffController;
use Illuminate\Support\Facades\Route;

// Staff login and session (KAN-158)  ->  /admin/v1/auth/...
Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('login', LoginController::class)->middleware('throttle:auth.login')->name('login');
    Route::post('refresh', RefreshTokenController::class)->name('refresh');
    Route::post('password/forgot', ForgotPasswordController::class)->middleware('throttle:auth.password')->name('password.forgot');
    Route::post('password/reset', ResetPasswordController::class)->middleware('throttle:auth.password')->name('password.reset');

    Route::middleware('auth:staff')->group(function (): void {
        Route::post('logout', LogoutController::class)->name('logout');
        Route::get('me', ShowCurrentStaffController::class)->name('me');
    });
});
