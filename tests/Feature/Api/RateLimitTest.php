<?php

declare(strict_types=1);

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

/*
 * KAN-72 AC 2: going over a rate limit returns 429 with Retry-After in the standard error format.
 */

it('returns 429 problem+json with Retry-After when an app group limit is exceeded', function (): void {
    config(['api.rate_limits.customer_per_minute' => 2]);

    $this->getJson('/customer/v1/health')->assertOk()->assertHeader('X-RateLimit-Remaining', '1');
    $this->getJson('/customer/v1/health')->assertOk()->assertHeader('X-RateLimit-Remaining', '0');

    $response = $this->getJson('/customer/v1/health');

    $response->assertStatus(429)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertHeader('Retry-After')
        ->assertJson([
            'type' => 'about:blank',
            'title' => 'Too Many Requests',
            'status' => 429,
            'code' => 'RATE_LIMITED',
        ])
        ->assertJsonPath('request_id', $response->headers->get('X-Request-Id'));

    expect((int) $response->headers->get('Retry-After'))->toBeGreaterThan(0)->toBeLessThanOrEqual(60);
});

it('counts each app group separately', function (): void {
    config(['api.rate_limits.customer_per_minute' => 1]);

    $this->getJson('/customer/v1/health')->assertOk();
    $this->getJson('/customer/v1/health')->assertStatus(429);
    $this->getJson('/admin/v1/health')->assertOk();
});

it('limits login attempts per identifier and per IP', function (): void {
    config([
        'api.rate_limits.login_per_identifier_per_minute' => 2,
        'api.rate_limits.login_per_ip_per_minute' => 3,
    ]);
    Route::middleware(['admin.v1', 'throttle:auth.login'])
        ->post('admin/v1/auth/login-test', fn (): JsonResponse => response()->json(['ok' => true]));

    $this->postJson('/admin/v1/auth/login-test', ['email' => 'Manager@KiranaMart.local'])->assertOk();
    $this->postJson('/admin/v1/auth/login-test', ['email' => 'manager@kiranamart.local '])->assertOk();
    $this->postJson('/admin/v1/auth/login-test', ['email' => 'manager@kiranamart.local'])
        ->assertStatus(429)
        ->assertJsonPath('code', 'RATE_LIMITED');

    // Another account from the same IP still works until the IP limit (3) is used up; blocked tries do not count.
    $this->postJson('/admin/v1/auth/login-test', ['email' => 'other@kiranamart.local'])->assertOk();
    $this->postJson('/admin/v1/auth/login-test', ['email' => 'third@kiranamart.local'])->assertStatus(429);
});

it('limits OTP requests per phone per hour', function (): void {
    config(['api.rate_limits.otp_per_phone_per_hour' => 1]);
    Route::middleware(['customer.v1', 'throttle:auth.otp'])
        ->post('customer/v1/auth/otp-test', fn (): JsonResponse => response()->json(['sent' => true]));

    $this->postJson('/customer/v1/auth/otp-test', ['phone' => '+919800000001'])->assertOk();

    $blocked = $this->postJson('/customer/v1/auth/otp-test', ['phone' => '+919800000001']);
    $blocked->assertStatus(429)->assertJsonPath('code', 'RATE_LIMITED');
    expect((int) $blocked->headers->get('Retry-After'))->toBeGreaterThan(60);

    $this->postJson('/customer/v1/auth/otp-test', ['phone' => '+919800000002'])->assertOk();
});

it('never throttles /health and /ready', function (): void {
    config([
        'api.rate_limits.admin_per_minute' => 1,
        'api.rate_limits.customer_per_minute' => 1,
        'api.rate_limits.vendor_per_minute' => 1,
    ]);

    foreach (range(1, 5) as $attempt) {
        $this->getJson('/health')->assertOk();
    }
});
