<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

/*
 * /customer/v1 shared routes. Middleware group "customer.v1", route names "customer.v1.*".
 * Module endpoints do NOT go here: they live in app/Modules/<Module>/Http/routes/customer_v1.php
 * (rules: docs/api-conventions.md).
 */
Route::get('health', HealthController::class)->name('health');
