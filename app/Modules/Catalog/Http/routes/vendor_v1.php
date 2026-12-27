<?php

declare(strict_types=1);

use App\Modules\Catalog\Http\Controllers\Vendor\Listings\AddListingsController;
use App\Modules\Catalog\Http\Controllers\Vendor\Listings\CopyListingsController;
use App\Modules\Catalog\Http\Controllers\Vendor\Listings\ListListingsController;
use App\Modules\Catalog\Http\Controllers\Vendor\Listings\PauseListingController;
use App\Modules\Catalog\Http\Controllers\Vendor\Listings\PauseListingsController;
use App\Modules\Catalog\Http\Controllers\Vendor\Listings\RemoveListingController;
use App\Modules\Catalog\Http\Controllers\Vendor\Listings\RemoveListingsController;
use App\Modules\Catalog\Http\Controllers\Vendor\Listings\ResumeListingController;
use App\Modules\Catalog\Http\Controllers\Vendor\Listings\ResumeListingsController;
use App\Modules\Catalog\Http\Controllers\Vendor\Listings\ShowListingController;
use App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests\CheckForProductController;
use App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests\FinishRequestPhotoController;
use App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests\ListOwnProductRequestsController;
use App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests\SendProductRequestAgainController;
use App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests\SendProductRequestController;
use App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests\ShowOwnProductRequestController;
use App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests\ShowRequestOptionsController;
use App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests\StartRequestPhotoController;
use App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests\TakeBackProductRequestController;
use App\Modules\Catalog\Http\Controllers\Vendor\Products\BrowseCatalogController;
use App\Modules\Catalog\Http\Controllers\Vendor\Products\ListShopBrandsController;
use App\Modules\Catalog\Http\Controllers\Vendor\Products\ListShopCategoriesController;
use App\Modules\Catalog\Http\Controllers\Vendor\Products\ShowCatalogProductController;
use Illuminate\Support\Facades\Route;

// The catalog as a vendor sees it (KAN-408)  ->  /vendor/v1/catalog/...   Rules: docs/vendor-listings.md
Route::prefix('catalog')->name('catalog.')->middleware(['auth:vendor', 'vendor.permission:listings.view'])->group(function (): void {
    Route::get('products', BrowseCatalogController::class)->name('products.index');
    Route::get('products/{product}', ShowCatalogProductController::class)->name('products.show');
    Route::get('categories', ListShopCategoriesController::class)->name('categories.index');
    Route::get('brands', ListShopBrandsController::class)->name('brands.index');
});

// What the vendor sells (KAN-408). {vendor_listing} of another vendor is a 404 on every route.
Route::prefix('catalog/listings')->name('catalog.listings.')->middleware('auth:vendor')->group(function (): void {
    $look = 'vendor.permission:listings.view';
    $change = 'vendor.permission:listings.manage';

    Route::get('/', ListListingsController::class)->middleware($look)->name('index');
    Route::post('/', AddListingsController::class)->middleware($change)->name('store');
    Route::post('copy', CopyListingsController::class)->middleware($change)->name('copy');
    Route::post('pause', PauseListingsController::class)->middleware($change)->name('pause-many');
    Route::post('resume', ResumeListingsController::class)->middleware($change)->name('resume-many');
    Route::post('remove', RemoveListingsController::class)->middleware($change)->name('remove-many');

    Route::get('{vendor_listing}', ShowListingController::class)->middleware($look)->name('show');
    Route::delete('{vendor_listing}', RemoveListingController::class)->middleware($change)->name('destroy');
    Route::post('{vendor_listing}/pause', PauseListingController::class)->middleware($change)->name('pause');
    Route::post('{vendor_listing}/resume', ResumeListingController::class)->middleware($change)->name('resume');
});

// Products the vendor asks for (KAN-409). Our staff decide under /admin/v1/catalog/product-requests.
Route::prefix('catalog')->name('catalog.')->middleware('auth:vendor')->group(function (): void {
    $look = 'vendor.permission:listings.view';
    $change = 'vendor.permission:listings.manage';

    Route::get('product-check', CheckForProductController::class)->middleware($look)->name('product-check.show');
    Route::get('request-options', ShowRequestOptionsController::class)->middleware($look)->name('request-options.show');

    Route::get('product-requests', ListOwnProductRequestsController::class)->middleware($look)->name('product-requests.index');
    Route::post('product-requests', SendProductRequestController::class)->middleware($change)->name('product-requests.store');
    Route::post('product-requests/uploads', StartRequestPhotoController::class)->middleware([$change, 'throttle:catalog.request-photos'])->name('product-requests.uploads.store');
    Route::post('product-requests/uploads/{upload}/complete', FinishRequestPhotoController::class)->middleware($change)->name('product-requests.uploads.complete');
    Route::get('product-requests/{product_request}', ShowOwnProductRequestController::class)->middleware($look)->name('product-requests.show');
    Route::post('product-requests/{product_request}/send-again', SendProductRequestAgainController::class)->middleware($change)->name('product-requests.send-again');
    Route::post('product-requests/{product_request}/take-back', TakeBackProductRequestController::class)->middleware($change)->name('product-requests.take-back');
});
