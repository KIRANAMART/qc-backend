<?php

declare(strict_types=1);

use App\Modules\Partners\Http\Controllers\Customer\ShowSellerController;
use Illuminate\Support\Facades\Route;

// "About this seller" on the product page (KAN-411)  ->  /customer/v1/partners/sellers/{vendor}  No login needed.
Route::get('partners/sellers/{vendor}', ShowSellerController::class)->name('partners.sellers.show');
