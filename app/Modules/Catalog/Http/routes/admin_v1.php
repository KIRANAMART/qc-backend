<?php

declare(strict_types=1);

use App\Modules\Catalog\Http\Controllers\Admin\Attributes\CreateAttributeController;
use App\Modules\Catalog\Http\Controllers\Admin\Attributes\DeleteAttributeController;
use App\Modules\Catalog\Http\Controllers\Admin\Attributes\ListAttributesController;
use App\Modules\Catalog\Http\Controllers\Admin\Attributes\ShowAttributeController;
use App\Modules\Catalog\Http\Controllers\Admin\Attributes\UpdateAttributeController;
use App\Modules\Catalog\Http\Controllers\Admin\Brands\CreateBrandController;
use App\Modules\Catalog\Http\Controllers\Admin\Brands\DeleteBrandController;
use App\Modules\Catalog\Http\Controllers\Admin\Brands\ListBrandsController;
use App\Modules\Catalog\Http\Controllers\Admin\Brands\ShowBrandController;
use App\Modules\Catalog\Http\Controllers\Admin\Brands\UpdateBrandController;
use App\Modules\Catalog\Http\Controllers\Admin\Categories\CreateCategoryController;
use App\Modules\Catalog\Http\Controllers\Admin\Categories\DeleteCategoryController;
use App\Modules\Catalog\Http\Controllers\Admin\Categories\ListCategoriesController;
use App\Modules\Catalog\Http\Controllers\Admin\Categories\ReorderCategoriesController;
use App\Modules\Catalog\Http\Controllers\Admin\Categories\ShowCategoryController;
use App\Modules\Catalog\Http\Controllers\Admin\Categories\UpdateCategoryController;
use App\Modules\Catalog\Http\Controllers\Admin\TaxClasses\CreateTaxClassController;
use App\Modules\Catalog\Http\Controllers\Admin\TaxClasses\DeleteTaxClassController;
use App\Modules\Catalog\Http\Controllers\Admin\TaxClasses\ListTaxClassesController;
use App\Modules\Catalog\Http\Controllers\Admin\TaxClasses\ShowTaxClassController;
use App\Modules\Catalog\Http\Controllers\Admin\TaxClasses\UpdateTaxClassController;
use Illuminate\Support\Facades\Route;

// Categories (KAN-402). One tree for all cities, so changes also need the "All cities" scope (CatalogChangeRequest).
Route::prefix('catalog/categories')->name('catalog.categories.')->middleware('auth:staff')->group(function (): void {
    Route::get('/', ListCategoriesController::class)->middleware('staff.permission:catalog.categories.view')->name('index');
    Route::post('/', CreateCategoryController::class)->middleware('staff.permission:catalog.categories.create')->name('store');
    Route::post('reorder', ReorderCategoriesController::class)->middleware('staff.permission:catalog.categories.edit')->name('reorder');
    Route::get('{category}', ShowCategoryController::class)->middleware('staff.permission:catalog.categories.view')->name('show');
    Route::patch('{category}', UpdateCategoryController::class)->middleware('staff.permission:catalog.categories.edit')->name('update');
    Route::delete('{category}', DeleteCategoryController::class)->middleware('staff.permission:catalog.categories.delete')->name('destroy');
});

// Brands (KAN-403)
Route::prefix('catalog/brands')->name('catalog.brands.')->middleware('auth:staff')->group(function (): void {
    Route::get('/', ListBrandsController::class)->middleware('staff.permission:catalog.brands.view')->name('index');
    Route::post('/', CreateBrandController::class)->middleware('staff.permission:catalog.brands.create')->name('store');
    Route::get('{brand}', ShowBrandController::class)->middleware('staff.permission:catalog.brands.view')->name('show');
    Route::patch('{brand}', UpdateBrandController::class)->middleware('staff.permission:catalog.brands.edit')->name('update');
    Route::delete('{brand}', DeleteBrandController::class)->middleware('staff.permission:catalog.brands.delete')->name('destroy');
});

// Attributes (KAN-403)
Route::prefix('catalog/attributes')->name('catalog.attributes.')->middleware('auth:staff')->group(function (): void {
    Route::get('/', ListAttributesController::class)->middleware('staff.permission:catalog.attributes.view')->name('index');
    Route::post('/', CreateAttributeController::class)->middleware('staff.permission:catalog.attributes.create')->name('store');
    Route::get('{attribute}', ShowAttributeController::class)->middleware('staff.permission:catalog.attributes.view')->name('show');
    Route::patch('{attribute}', UpdateAttributeController::class)->middleware('staff.permission:catalog.attributes.edit')->name('update');
    Route::delete('{attribute}', DeleteAttributeController::class)->middleware('staff.permission:catalog.attributes.delete')->name('destroy');
});

// Tax classes: HSN code + GST rate (KAN-403)
Route::prefix('catalog/tax-classes')->name('catalog.tax-classes.')->middleware('auth:staff')->group(function (): void {
    Route::get('/', ListTaxClassesController::class)->middleware('staff.permission:catalog.tax.view')->name('index');
    Route::post('/', CreateTaxClassController::class)->middleware('staff.permission:catalog.tax.create')->name('store');
    Route::get('{tax_class}', ShowTaxClassController::class)->middleware('staff.permission:catalog.tax.view')->name('show');
    Route::patch('{tax_class}', UpdateTaxClassController::class)->middleware('staff.permission:catalog.tax.edit')->name('update');
    Route::delete('{tax_class}', DeleteTaxClassController::class)->middleware('staff.permission:catalog.tax.delete')->name('destroy');
});
