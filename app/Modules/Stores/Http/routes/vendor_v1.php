<?php

declare(strict_types=1);

use App\Modules\Stores\Http\Controllers\Vendor\ListCitiesController;
use Illuminate\Support\Facades\Route;

// Cities for vendor registration (KAN-316)  ->  /vendor/v1/stores/cities  No login needed.
Route::get('stores/cities', ListCitiesController::class)->name('stores.cities.index');
