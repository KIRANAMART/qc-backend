<?php

declare(strict_types=1);

use App\Modules\Identity\Http\Controllers\Customer\Addresses\CreateAddressController;
use App\Modules\Identity\Http\Controllers\Customer\Addresses\DeleteAddressController;
use App\Modules\Identity\Http\Controllers\Customer\Addresses\ListAddressesController;
use App\Modules\Identity\Http\Controllers\Customer\Addresses\MakeAddressDefaultController;
use App\Modules\Identity\Http\Controllers\Customer\Addresses\ShowAddressController;
use App\Modules\Identity\Http\Controllers\Customer\Addresses\UpdateAddressController;
use App\Modules\Identity\Http\Controllers\Customer\Addresses\UseAddressController;
use App\Modules\Identity\Http\Controllers\Customer\Auth\AddPhoneController;
use App\Modules\Identity\Http\Controllers\Customer\Auth\ForgotPasswordController;
use App\Modules\Identity\Http\Controllers\Customer\Auth\GoogleSignInController;
use App\Modules\Identity\Http\Controllers\Customer\Auth\LoginController;
use App\Modules\Identity\Http\Controllers\Customer\Auth\LogoutController;
use App\Modules\Identity\Http\Controllers\Customer\Auth\RefreshTokenController;
use App\Modules\Identity\Http\Controllers\Customer\Auth\RegisterController;
use App\Modules\Identity\Http\Controllers\Customer\Auth\RequestOtpController;
use App\Modules\Identity\Http\Controllers\Customer\Auth\ResendEmailVerificationController;
use App\Modules\Identity\Http\Controllers\Customer\Auth\ResetPasswordController;
use App\Modules\Identity\Http\Controllers\Customer\Auth\ShowCurrentCustomerController;
use App\Modules\Identity\Http\Controllers\Customer\Auth\UpdateProfileController;
use App\Modules\Identity\Http\Controllers\Customer\Auth\VerifyEmailController;
use App\Modules\Identity\Http\Controllers\Customer\Auth\VerifyOtpController;
use Illuminate\Support\Facades\Route;

// Customer login (KAN-162)  ->  /customer/v1/auth/...   Rules: docs/customer-auth.md
Route::prefix('auth')->name('auth.')->group(function (): void {
    // Mobile + OTP (main way in; creates the account on first sign-in).
    Route::post('otp/request', RequestOtpController::class)->middleware('throttle:auth.otp')->name('otp.request');
    Route::post('otp/verify', VerifyOtpController::class)->name('otp.verify');

    // Email + password.
    Route::post('register', RegisterController::class)->middleware('throttle:auth.password')->name('register');
    Route::post('email/verify', VerifyEmailController::class)->name('email.verify');
    Route::post('email/verification', ResendEmailVerificationController::class)->middleware('throttle:auth.password')->name('email.resend');
    Route::post('login', LoginController::class)->middleware('throttle:auth.login')->name('login');
    Route::post('password/forgot', ForgotPasswordController::class)->middleware('throttle:auth.password')->name('password.forgot');
    Route::post('password/reset', ResetPasswordController::class)->middleware('throttle:auth.password')->name('password.reset');

    // Google.
    Route::post('google', GoogleSignInController::class)->middleware('throttle:auth.login')->name('google');

    // Session.
    Route::post('refresh', RefreshTokenController::class)->name('refresh');

    Route::middleware('auth:customer')->group(function (): void {
        Route::post('logout', LogoutController::class)->name('logout');
        Route::get('me', ShowCurrentCustomerController::class)->name('me');
        Route::patch('me', UpdateProfileController::class)->name('me.update');
        Route::post('me/phone', AddPhoneController::class)->name('me.phone');
    });
});

// Address book (KAN-262)  ->  /customer/v1/addresses   Rules: docs/customer-addresses.md
// {address} is looked up among the addresses of the signed-in customer only (IdentityServiceProvider).
Route::middleware('auth:customer')->prefix('addresses')->name('addresses.')->group(function (): void {
    Route::get('/', ListAddressesController::class)->name('index');
    Route::post('/', CreateAddressController::class)->name('store');
    Route::get('{address}', ShowAddressController::class)->name('show');
    Route::patch('{address}', UpdateAddressController::class)->name('update');
    Route::delete('{address}', DeleteAddressController::class)->name('destroy');
    Route::post('{address}/make-default', MakeAddressDefaultController::class)->name('make-default');
    Route::post('{address}/use', UseAddressController::class)->name('use');
});
