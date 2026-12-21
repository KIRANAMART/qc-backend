<?php

declare(strict_types=1);

use App\Modules\Stores\Http\Controllers\Admin\Cities\CreateCityController;
use App\Modules\Stores\Http\Controllers\Admin\Cities\ListCitiesController;
use App\Modules\Stores\Http\Controllers\Admin\Cities\ShowCityController;
use App\Modules\Stores\Http\Controllers\Admin\Cities\UpdateCityController;
use App\Modules\Stores\Http\Controllers\Admin\Stores\CloseStoreController;
use App\Modules\Stores\Http\Controllers\Admin\Stores\CreateStoreController;
use App\Modules\Stores\Http\Controllers\Admin\Stores\ListStoresController;
use App\Modules\Stores\Http\Controllers\Admin\Stores\OpenStoreController;
use App\Modules\Stores\Http\Controllers\Admin\Stores\ShowStoreController;
use App\Modules\Stores\Http\Controllers\Admin\Stores\UpdateStoreController;
use Illuminate\Support\Facades\Route;

// Cities (KAN-259)  ->  /admin/v1/stores/cities. No delete in Release 1.
Route::prefix('stores/cities')->name('stores.cities.')->middleware('auth:staff')->group(function (): void {
    Route::get('/', ListCitiesController::class)->middleware('staff.permission:stores.cities.view')->name('index');
    Route::post('/', CreateCityController::class)->middleware('staff.permission:stores.cities.create')->name('store');
    Route::get('{city}', ShowCityController::class)->middleware('staff.permission:stores.cities.view')->name('show');
    Route::patch('{city}', UpdateCityController::class)->middleware('staff.permission:stores.cities.edit')->name('update');
});

// Dark stores (KAN-260)  ->  /admin/v1/stores. No delete in Release 1.
Route::prefix('stores')->name('stores.')->middleware('auth:staff')->group(function (): void {
    Route::get('/', ListStoresController::class)->middleware('staff.permission:stores.list.view')->name('index');
    Route::post('/', CreateStoreController::class)->middleware('staff.permission:stores.list.create')->name('store');
    Route::get('{store}', ShowStoreController::class)->middleware('staff.permission:stores.list.view')->name('show');
    Route::patch('{store}', UpdateStoreController::class)->middleware('staff.permission:stores.list.edit')->name('update');
    // The switch belongs to the people who run the store: city heads and store managers.
    Route::post('{store}/open', OpenStoreController::class)->middleware('staff.permission:stores.timings.edit')->name('open');
    Route::post('{store}/close', CloseStoreController::class)->middleware('staff.permission:stores.timings.edit')->name('close');
});
