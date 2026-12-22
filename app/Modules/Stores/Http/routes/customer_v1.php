<?php

declare(strict_types=1);

use App\Modules\Stores\Http\Controllers\Customer\CheckServiceabilityController;
use App\Modules\Stores\Http\Controllers\Customer\CreateServiceRequestController;
use Illuminate\Support\Facades\Route;

// Do we deliver here? (KAN-261) and "Notify me" (KAN-262)  ->  /customer/v1/stores/...  No login needed.
Route::prefix('stores')->name('stores.')->group(function (): void {
    Route::post('serviceability/check', CheckServiceabilityController::class)->name('serviceability.check');
    Route::post('service-requests', CreateServiceRequestController::class)->middleware('throttle:service-requests')->name('service-requests.store');
});
