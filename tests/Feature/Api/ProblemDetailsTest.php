<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
 * Standard error format (doc 07): RFC 9457 problem+json with a stable code and the request id.
 */

it('returns NOT_FOUND for an unknown API route, even without an Accept header', function (): void {
    $response = $this->get('/admin/v1/does-not-exist', ['Accept' => 'text/html']);

    $response->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson(['status' => 404, 'code' => 'NOT_FOUND', 'title' => 'Not Found'])
        ->assertJsonPath('request_id', $response->headers->get('X-Request-Id'));
});

it('returns METHOD_NOT_ALLOWED for a wrong verb', function (): void {
    $this->postJson('/admin/v1/health')
        ->assertStatus(405)
        ->assertJson(['status' => 405, 'code' => 'METHOD_NOT_ALLOWED']);
});

it('returns VALIDATION_FAILED (400) with field errors', function (): void {
    Route::middleware('customer.v1')->post('customer/v1/validation-test', function (Request $request): array {
        return $request->validate(['phone' => ['required', 'string']]);
    });

    $this->postJson('/customer/v1/validation-test', [])
        ->assertStatus(400)
        ->assertJson([
            'status' => 400,
            'code' => 'VALIDATION_FAILED',
            'errors' => [['field' => 'phone']],
        ]);
});

it('hides internal error details when debug is off', function (): void {
    config(['app.debug' => false]);
    Route::middleware('vendor.v1')->get('vendor/v1/boom-test', function (): never {
        throw new RuntimeException('database password is hunter2');
    });

    $response = $this->getJson('/vendor/v1/boom-test');

    $response->assertStatus(500)->assertJson(['status' => 500, 'code' => 'INTERNAL_SERVER_ERROR']);
    expect($response->getContent())->not->toContain('hunter2');
});

it('leaves non-API pages to the normal Laravel renderer', function (): void {
    $response = $this->get('/no-such-page');

    $response->assertNotFound();
    expect($response->headers->get('Content-Type'))->not->toContain('problem+json');
});
