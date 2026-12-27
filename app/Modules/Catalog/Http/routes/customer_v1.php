<?php

declare(strict_types=1);

use App\Modules\Catalog\Http\Controllers\Customer\BrowseCategoryController;
use App\Modules\Catalog\Http\Controllers\Customer\ListCategoriesController;
use App\Modules\Catalog\Http\Controllers\Customer\ListPopularWordsController;
use App\Modules\Catalog\Http\Controllers\Customer\SearchProductsController;
use App\Modules\Catalog\Http\Controllers\Customer\ShowHomeController;
use App\Modules\Catalog\Http\Controllers\Customer\ShowProductController;
use App\Modules\Catalog\Http\Controllers\Customer\SuggestSearchesController;
use Illuminate\Support\Facades\Route;

// Shop pages (KAN-372) and the category tree (KAN-402)  ->  /customer/v1/catalog/...  No login needed.
Route::prefix('catalog')->name('catalog.')->group(function (): void {
    Route::get('home', ShowHomeController::class)->name('home.show');
    Route::get('categories', ListCategoriesController::class)->name('categories.index');
    Route::get('categories/{category_slug}/products', BrowseCategoryController::class)->name('categories.products.index');
    Route::get('products/{product}', ShowProductController::class)->name('products.show');
});

// Search (KAN-373)  ->  /customer/v1/catalog/search...  No login needed. Rules: docs/search.md
Route::prefix('catalog/search')->name('catalog.search.')->group(function (): void {
    Route::get('/', SearchProductsController::class)->name('index');
    Route::get('popular', ListPopularWordsController::class)->name('popular');
    // Called while typing, so it has its own limit and does not use up the one of all other pages.
    Route::get('suggestions', SuggestSearchesController::class)->name('suggestions')
        ->withoutMiddleware('throttle:customer.v1')->middleware('throttle:catalog.suggestions');
});
