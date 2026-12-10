<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

// /customer/v1 routes. Module routes are added here as modules get built.
Route::get('health', HealthController::class)->name('health');
