<?php

declare(strict_types=1);

use App\Modules\Partners\Http\Controllers\Vendor\Locations\CreateLocationController;
use App\Modules\Partners\Http\Controllers\Vendor\Locations\ListLocationsController;
use App\Modules\Partners\Http\Controllers\Vendor\Locations\RemoveLocationController;
use App\Modules\Partners\Http\Controllers\Vendor\Locations\ShowLocationController;
use App\Modules\Partners\Http\Controllers\Vendor\Locations\SwitchOffLocationController;
use App\Modules\Partners\Http\Controllers\Vendor\Locations\SwitchOnLocationController;
use App\Modules\Partners\Http\Controllers\Vendor\Locations\UpdateLocationController;
use App\Modules\Partners\Http\Controllers\Vendor\Profile\ShowOwnProfileController;
use App\Modules\Partners\Http\Controllers\Vendor\Profile\UpdateOwnProfileController;
use App\Modules\Partners\Http\Controllers\Vendor\Registration\EndRegistrationSessionController;
use App\Modules\Partners\Http\Controllers\Vendor\Registration\FinishDocumentUploadController;
use App\Modules\Partners\Http\Controllers\Vendor\Registration\LinkToOwnDocumentController;
use App\Modules\Partners\Http\Controllers\Vendor\Registration\RequestRegistrationCodeController;
use App\Modules\Partners\Http\Controllers\Vendor\Registration\SaveBankStepController;
use App\Modules\Partners\Http\Controllers\Vendor\Registration\SaveBusinessStepController;
use App\Modules\Partners\Http\Controllers\Vendor\Registration\SaveDocumentsStepController;
use App\Modules\Partners\Http\Controllers\Vendor\Registration\SaveOwnerStepController;
use App\Modules\Partners\Http\Controllers\Vendor\Registration\ShowOwnApplicationController;
use App\Modules\Partners\Http\Controllers\Vendor\Registration\StartDocumentUploadController;
use App\Modules\Partners\Http\Controllers\Vendor\Registration\StartNewApplicationController;
use App\Modules\Partners\Http\Controllers\Vendor\Registration\SubmitOwnApplicationController;
use App\Modules\Partners\Http\Controllers\Vendor\Registration\VerifyRegistrationCodeController;
use Illuminate\Support\Facades\Route;

// Vendor registration (KAN-316)  ->  /vendor/v1/partners/...   Rules: docs/vendor-registration.md
Route::prefix('partners/registration')->name('partners.registration.')->group(function (): void {
    Route::post('otp/request', RequestRegistrationCodeController::class)->middleware('throttle:auth.otp')->name('otp.request');
    Route::post('otp/verify', VerifyRegistrationCodeController::class)->name('otp.verify');
    Route::post('logout', EndRegistrationSessionController::class)->middleware('auth:vendor-applicant')->name('logout');
});

// One application per session, so there is no id in the path: nobody can ask for the application of someone else.
Route::prefix('partners/application')->name('partners.application.')->middleware('auth:vendor-applicant')->group(function (): void {
    Route::get('/', ShowOwnApplicationController::class)->name('show');
    Route::patch('business', SaveBusinessStepController::class)->name('business.update');
    Route::patch('owner', SaveOwnerStepController::class)->name('owner.update');
    Route::patch('documents', SaveDocumentsStepController::class)->name('documents.update');
    Route::patch('bank', SaveBankStepController::class)->name('bank.update');
    Route::post('submit', SubmitOwnApplicationController::class)->name('submit');
    Route::post('start-new', StartNewApplicationController::class)->name('start-new');

    Route::post('uploads', StartDocumentUploadController::class)->middleware('throttle:partners.uploads')->name('uploads.store');
    Route::post('uploads/{upload}/complete', FinishDocumentUploadController::class)->name('uploads.complete');
    Route::post('documents/{document}/link', LinkToOwnDocumentController::class)->name('documents.link');
});

// The approved vendor (KAN-317)  ->  /vendor/v1/partners/...   Rules: docs/vendor-locations.md
Route::middleware('auth:vendor')->prefix('partners')->name('partners.')->group(function (): void {
    Route::get('profile', ShowOwnProfileController::class)->middleware('vendor.permission:profile.view')->name('profile.show');
    Route::patch('profile', UpdateOwnProfileController::class)->middleware('vendor.permission:profile.manage')->name('profile.update');

    // {vendor_location} of another vendor is a 404 on every route.
    Route::get('locations', ListLocationsController::class)->middleware('vendor.permission:locations.view')->name('locations.index');
    Route::post('locations', CreateLocationController::class)->middleware('vendor.permission:locations.manage')->name('locations.store');
    Route::get('locations/{vendor_location}', ShowLocationController::class)->middleware('vendor.permission:locations.view')->name('locations.show');
    Route::patch('locations/{vendor_location}', UpdateLocationController::class)->middleware('vendor.permission:locations.manage')->name('locations.update');
    Route::delete('locations/{vendor_location}', RemoveLocationController::class)->middleware('vendor.permission:locations.manage')->name('locations.destroy');
    Route::post('locations/{vendor_location}/switch-on', SwitchOnLocationController::class)->middleware('vendor.permission:locations.switch')->name('locations.switch-on');
    Route::post('locations/{vendor_location}/switch-off', SwitchOffLocationController::class)->middleware('vendor.permission:locations.switch')->name('locations.switch-off');
});
