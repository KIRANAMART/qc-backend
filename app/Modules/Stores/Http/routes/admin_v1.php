<?php

declare(strict_types=1);

use App\Modules\Stores\Http\Controllers\Admin\Cities\CreateCityController;
use App\Modules\Stores\Http\Controllers\Admin\Cities\ListCitiesController;
use App\Modules\Stores\Http\Controllers\Admin\Cities\ShowCityController;
use App\Modules\Stores\Http\Controllers\Admin\Cities\UpdateCityController;
use Illuminate\Support\Facades\Route;

// Cities (KAN-259)  ->  /admin/v1/stores/cities. No delete in Release 1.
Route::prefix('stores/cities')->name('stores.cities.')->middleware('auth:staff')->group(function (): void {
    Route::get('/', ListCitiesController::class)->middleware('staff.permission:stores.cities.view')->name('index');
    Route::post('/', CreateCityController::class)->middleware('staff.permission:stores.cities.create')->name('store');
    Route::get('{city}', ShowCityController::class)->middleware('staff.permission:stores.cities.view')->name('show');
    Route::patch('{city}', UpdateCityController::class)->middleware('staff.permission:stores.cities.edit')->name('update');
});
