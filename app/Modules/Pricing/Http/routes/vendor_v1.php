<?php

declare(strict_types=1);

use App\Modules\Pricing\Http\Controllers\Vendor\CopyVendorPricesController;
use App\Modules\Pricing\Http\Controllers\Vendor\ListingHistoryController;
use App\Modules\Pricing\Http\Controllers\Vendor\ListOwnMrpRequestsController;
use App\Modules\Pricing\Http\Controllers\Vendor\ListVendorPricesController;
use App\Modules\Pricing\Http\Controllers\Vendor\SaveVendorPricesController;
use App\Modules\Pricing\Http\Controllers\Vendor\SendMrpRequestController;
use Illuminate\Support\Facades\Route;

// The vendor's own prices (KAN-471)  ->  /vendor/v1/pricing/...   The vendor always comes from the token. Rules: docs/pricing.md
Route::prefix('pricing')->name('pricing.')->middleware('auth:vendor')->group(function (): void {
    $look = 'vendor.permission:prices.view';
    $change = 'vendor.permission:prices.manage';
    Route::get('prices', ListVendorPricesController::class)->middleware($look)->name('prices.index');
    Route::post('prices', SaveVendorPricesController::class)->middleware($change)->name('prices.store');
    Route::post('prices/copy', CopyVendorPricesController::class)->middleware($change)->name('prices.copy');
    Route::get('prices/{listing}/history', ListingHistoryController::class)->middleware($look)->name('prices.history');
    Route::get('mrp-requests', ListOwnMrpRequestsController::class)->middleware($look)->name('mrp-requests.index');
    Route::post('mrp-requests', SendMrpRequestController::class)->middleware($change)->name('mrp-requests.store');
});
