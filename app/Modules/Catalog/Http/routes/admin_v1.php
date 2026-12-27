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
use App\Modules\Catalog\Http\Controllers\Admin\Media\CropImageController;
use App\Modules\Catalog\Http\Controllers\Admin\Media\DeleteImageController;
use App\Modules\Catalog\Http\Controllers\Admin\Media\FinishImageUploadController;
use App\Modules\Catalog\Http\Controllers\Admin\Media\ListImagesController;
use App\Modules\Catalog\Http\Controllers\Admin\Media\ReplaceImageController;
use App\Modules\Catalog\Http\Controllers\Admin\Media\ShowImageController;
use App\Modules\Catalog\Http\Controllers\Admin\Media\StartImageUploadController;
use App\Modules\Catalog\Http\Controllers\Admin\Media\UpdateImageController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductRequests\ApproveProductRequestController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductRequests\ListProductRequestsController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductRequests\MergeProductRequestController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductRequests\RejectProductRequestController;
use App\Modules\Catalog\Http\Controllers\Admin\ProductRequests\ShowProductRequestController;
use App\Modules\Catalog\Http\Controllers\Admin\Products\ActivateProductController;
use App\Modules\Catalog\Http\Controllers\Admin\Products\CreateProductController;
use App\Modules\Catalog\Http\Controllers\Admin\Products\DeleteProductController;
use App\Modules\Catalog\Http\Controllers\Admin\Products\HideProductController;
use App\Modules\Catalog\Http\Controllers\Admin\Products\ListProductsController;
use App\Modules\Catalog\Http\Controllers\Admin\Products\ShowProductController;
use App\Modules\Catalog\Http\Controllers\Admin\Products\UpdateProductController;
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

// Products with their pack sizes (KAN-404). Who approves product requests compares them with the catalog, so may look too.
Route::prefix('catalog/products')->name('catalog.products.')->middleware('auth:staff')->group(function (): void {
    Route::get('/', ListProductsController::class)->middleware('staff.permission:catalog.products.view|catalog.approvals.view')->name('index');
    Route::post('/', CreateProductController::class)->middleware('staff.permission:catalog.products.create')->name('store');
    Route::get('{product}', ShowProductController::class)->middleware('staff.permission:catalog.products.view|catalog.approvals.view')->name('show');
    Route::patch('{product}', UpdateProductController::class)->middleware('staff.permission:catalog.products.edit')->name('update');
    Route::post('{product}/activate', ActivateProductController::class)->middleware('staff.permission:catalog.products.edit')->name('activate');
    Route::post('{product}/hide', HideProductController::class)->middleware('staff.permission:catalog.products.edit')->name('hide');
    Route::delete('{product}', DeleteProductController::class)->middleware('staff.permission:catalog.products.delete')->name('destroy');
});

// Products vendors ask for (KAN-406). Vendors send them with KAN-371.
Route::prefix('catalog/product-requests')->name('catalog.product-requests.')->middleware('auth:staff')->group(function (): void {
    Route::get('/', ListProductRequestsController::class)->middleware('staff.permission:catalog.approvals.view')->name('index');
    Route::get('{product_request}', ShowProductRequestController::class)->middleware('staff.permission:catalog.approvals.view')->name('show');
    Route::post('{product_request}/approve', ApproveProductRequestController::class)->middleware('staff.permission:catalog.approvals.approve')->name('approve');
    Route::post('{product_request}/merge', MergeProductRequestController::class)->middleware('staff.permission:catalog.approvals.approve')->name('merge');
    Route::post('{product_request}/reject', RejectProductRequestController::class)->middleware('staff.permission:catalog.approvals.approve')->name('reject');
});

// Media library (KAN-405). The product, category and brand forms upload and pick images too, so their editors may.
Route::prefix('catalog/media')->name('catalog.media.')->middleware('auth:staff')->group(function (): void {
    $look = 'staff.permission:catalog.media.view|catalog.products.create|catalog.products.edit|catalog.categories.create|catalog.categories.edit|catalog.brands.create|catalog.brands.edit';
    $upload = 'staff.permission:catalog.media.create|catalog.media.edit|catalog.products.create|catalog.products.edit|catalog.categories.create|catalog.categories.edit|catalog.brands.create|catalog.brands.edit';
    $crop = 'staff.permission:catalog.media.edit|catalog.products.create|catalog.products.edit';

    Route::get('/', ListImagesController::class)->middleware($look)->name('index');
    Route::post('uploads', StartImageUploadController::class)->middleware($upload)->name('uploads.store');
    Route::post('uploads/{upload}/complete', FinishImageUploadController::class)->middleware($upload)->name('uploads.complete');
    Route::get('{image}', ShowImageController::class)->middleware($look)->name('show');
    Route::patch('{image}', UpdateImageController::class)->middleware('staff.permission:catalog.media.edit')->name('update');
    Route::post('{image}/crop', CropImageController::class)->middleware($crop)->name('crop');
    Route::post('{image}/replace', ReplaceImageController::class)->middleware('staff.permission:catalog.media.edit')->name('replace');
    Route::delete('{image}', DeleteImageController::class)->middleware('staff.permission:catalog.media.delete')->name('destroy');
});
