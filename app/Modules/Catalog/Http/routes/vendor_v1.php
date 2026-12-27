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
