<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

/*
 * /admin/v1 shared routes. Middleware group "admin.v1", route names "admin.v1.*".
 * Module endpoints do NOT go here: they live in app/Modules/<Module>/Http/routes/admin_v1.php
 * (rules: docs/api-conventions.md).
 */
Route::get('health', HealthController::class)->name('health');
