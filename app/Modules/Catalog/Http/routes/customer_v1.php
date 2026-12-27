<?php

declare(strict_types=1);

use App\Modules\Catalog\Http\Controllers\Customer\ListCategoriesController;
use Illuminate\Support\Facades\Route;

// Category tree (KAN-402)  ->  /customer/v1/catalog/categories  No login needed.
Route::get('catalog/categories', ListCategoriesController::class)->name('catalog.categories.index');
