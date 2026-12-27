<?php

declare(strict_types=1);

use App\Modules\Pricing\Http\Controllers\Customer\CheckCouponController;
use App\Modules\Pricing\Http\Controllers\Customer\ListCartCouponsController;
use App\Modules\Pricing\Http\Controllers\Customer\ListShopPricesController;
use App\Modules\Pricing\Http\Controllers\Customer\QuoteCartController;
use App\Modules\Pricing\Http\Controllers\Customer\ShowQuoteController;
use Illuminate\Support\Facades\Route;

// Coupons in the cart (KAN-478)  ->  /customer/v1/pricing/coupons   No login needed. Rules: docs/coupons.md
Route::prefix('pricing/coupons')->name('pricing.coupons.')->group(function (): void {
    Route::get('/', ListCartCouponsController::class)->name('index');
    Route::post('check', CheckCouponController::class)->name('check');
});

// Prices and the bill (KAN-480, KAN-481)  ->  /customer/v1/pricing   No login needed. Rules: docs/quotes.md
Route::prefix('pricing')->name('pricing.')->group(function (): void {
    Route::get('prices', ListShopPricesController::class)->name('prices.index');
    Route::post('quotes', QuoteCartController::class)->name('quotes.store');
    Route::get('quotes/{quote}', ShowQuoteController::class)->name('quotes.show');
});
