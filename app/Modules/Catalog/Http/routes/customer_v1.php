<?php

declare(strict_types=1);

use App\Modules\Catalog\Http\Controllers\Customer\BrowseCategoryController;
use App\Modules\Catalog\Http\Controllers\Customer\ListCategoriesController;
use App\Modules\Catalog\Http\Controllers\Customer\ShowHomeController;
use App\Modules\Catalog\Http\Controllers\Customer\ShowProductController;
use Illuminate\Support\Facades\Route;

// Shop pages (KAN-372) and the category tree (KAN-402)  ->  /customer/v1/catalog/...  No login needed.
Route::prefix('catalog')->name('catalog.')->group(function (): void {
    Route::get('home', ShowHomeController::class)->name('home.show');
    Route::get('categories', ListCategoriesController::class)->name('categories.index');
    Route::get('categories/{category_slug}/products', BrowseCategoryController::class)->name('categories.products.index');
    Route::get('products/{product}', ShowProductController::class)->name('products.show');
});
