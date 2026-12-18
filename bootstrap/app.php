<?php

use App\Http\Api\ApiGroup;
use App\Http\Api\ApiRoutes;
use App\Http\Api\ProblemRenderer;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Liveness and readiness probes for Kubernetes: /health and /ready (never throttled)
            Route::middleware('probes')->group(base_path('routes/probes.php'));

            // One API group per app: /{app}/v1, middleware group "{app}.v1", route names "{app}.v1.*"
            ApiRoutes::register();
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Every response (API, probes, 404s) gets a request id and the security headers.
        $middleware->prepend([AssignRequestId::class, SecurityHeaders::class]);

        $middleware->group('probes', [ForceJsonResponse::class]);

        // Own middleware group per API group (docs/api-conventions.md).
        foreach (ApiGroup::cases() as $group) {
            $middleware->group($group->key(), [
                ForceJsonResponse::class,
                "throttle:{$group->key()}",
                SubstituteBindings::class,
                // Auth (Sanctum) and permission middleware are added here by the auth tickets.
            ]);
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Unhandled exceptions go to Sentry (KAN-40). No-op while SENTRY_LARAVEL_DSN is empty.
        Integration::handles($exceptions);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => ApiGroup::isApiRequest($request) || $request->expectsJson(),
        );

        // API errors as RFC 9457 problem+json with a stable code (doc 07).
        $exceptions->render(fn (Throwable $e, Request $request) => ProblemRenderer::render($e, $request));
    })->create();
