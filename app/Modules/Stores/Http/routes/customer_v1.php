<?php

declare(strict_types=1);

use App\Modules\Stores\Http\Controllers\Customer\CheckServiceabilityController;
use Illuminate\Support\Facades\Route;

// Do we deliver here? (KAN-261)  ->  /customer/v1/stores/serviceability/check. No login needed.
Route::prefix('stores')->name('stores.')->group(function (): void {
    Route::post('serviceability/check', CheckServiceabilityController::class)->name('serviceability.check');
});
