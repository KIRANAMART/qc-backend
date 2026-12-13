<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

/*
 * /vendor/v1 shared routes. Middleware group "vendor.v1", route names "vendor.v1.*".
 * Module endpoints do NOT go here: they live in app/Modules/<Module>/Http/routes/vendor_v1.php
 * (rules: docs/api-conventions.md).
 */
Route::get('health', HealthController::class)->name('health');
