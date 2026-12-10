<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Liveness and readiness probes for Kubernetes: /health and /ready
            Route::middleware('api')->group(base_path('routes/probes.php'));

            // One API group per app, versioned in the URL (doc 04 / doc 07)
            foreach (['admin', 'customer', 'vendor'] as $group) {
                Route::middleware('api')
                    ->prefix("{$group}/v1")
                    ->name("{$group}.v1.")
                    ->group(base_path("routes/api/{$group}_v1.php"));
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('admin/*', 'customer/*', 'vendor/*', 'health', 'ready')
                || $request->expectsJson(),
        );
    })->create();
