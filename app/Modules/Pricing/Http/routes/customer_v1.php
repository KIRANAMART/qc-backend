<?php

declare(strict_types=1);

use App\Modules\Pricing\Http\Controllers\Customer\CheckCouponController;
use App\Modules\Pricing\Http\Controllers\Customer\ListCartCouponsController;
use Illuminate\Support\Facades\Route;

// Coupons in the cart (KAN-478)  ->  /customer/v1/pricing/coupons   No login needed. Rules: docs/coupons.md
Route::prefix('pricing/coupons')->name('pricing.coupons.')->group(function (): void {
    Route::get('/', ListCartCouponsController::class)->name('index');
    Route::post('check', CheckCouponController::class)->name('check');
});
