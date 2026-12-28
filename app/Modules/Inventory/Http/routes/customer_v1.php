<?php

declare(strict_types=1);

use App\Modules\Inventory\Http\Controllers\Customer\ListAvailabilityController;
use App\Modules\Inventory\Http\Controllers\Customer\ListStockAlertsController;
use App\Modules\Inventory\Http\Controllers\Customer\TurnOffStockAlertController;
use App\Modules\Inventory\Http\Controllers\Customer\TurnOnStockAlertController;
use Illuminate\Support\Facades\Route;

// Stock in the shop and "Notify me" (KAN-538)  ->  /customer/v1/inventory/...   Rules: docs/availability.md
Route::prefix('inventory')->name('inventory.')->group(function (): void {
    // No login needed.
    Route::get('availability', ListAvailabilityController::class)->name('availability.index');

    Route::middleware('auth:customer')->prefix('stock-alerts')->name('stock-alerts.')->group(function (): void {
        Route::get('/', ListStockAlertsController::class)->name('index');
        Route::middleware('throttle:inventory.stock-alerts')->group(function (): void {
            Route::post('/', TurnOnStockAlertController::class)->name('store');
            Route::delete('{stock_alert}', TurnOffStockAlertController::class)->name('destroy');
        });
    });
});
