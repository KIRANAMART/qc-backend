<?php

declare(strict_types=1);

use App\Http\Api\ApiGroup;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Foundation\Http\Kernel;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

/*
 * KAN-72 AC 1: every API group runs through its own middleware group
 * (JSON, request id, security headers, throttle).
 */

it('defines its own middleware group with JSON and throttle', function (ApiGroup $group): void {
    $groups = app(Kernel::class)->getMiddlewareGroups();

    expect($groups)->toHaveKey($group->key())
        ->and($groups[$group->key()])->toBe([
            ForceJsonResponse::class,
            "throttle:{$group->key()}",
            SubstituteBindings::class,
        ]);
})->with(ApiGroup::cases());

it('runs every route of the group through that middleware group', function (ApiGroup $group): void {
    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route): bool => str_starts_with($route->uri(), $group->prefix().'/'));

    expect($routes)->not->toBeEmpty();

    foreach ($routes as $route) {
        expect($route->gatherMiddleware())->toContain($group->key());
    }
})->with(ApiGroup::cases());

it('answers with request id, security headers and rate limit headers', function (ApiGroup $group): void {
    $response = $this->get("/{$group->prefix()}/health", ['Accept' => 'text/html']);

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/json')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'")
        ->assertHeader('X-RateLimit-Limit', (string) config("api.rate_limits.{$group->value}_per_minute"));

    expect($response->headers->get('X-Request-Id'))->toMatch('/\Areq_[0-9a-z]{26}\z/');
})->with(ApiGroup::cases());

it('keeps a safe incoming X-Request-Id and replaces an unsafe one', function (): void {
    $this->getJson('/admin/v1/health', ['X-Request-Id' => 'admin-web-7f3a9c21'])
        ->assertHeader('X-Request-Id', 'admin-web-7f3a9c21');

    $unsafe = $this->getJson('/admin/v1/health', ['X-Request-Id' => 'bad id <script>']);

    expect($unsafe->headers->get('X-Request-Id'))->toStartWith('req_');
});

it('does not throttle the Kubernetes probes', function (): void {
    $this->getJson('/health')
        ->assertOk()
        ->assertHeader('X-Request-Id')
        ->assertHeaderMissing('X-RateLimit-Limit');
});
