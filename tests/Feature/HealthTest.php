<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

beforeEach(function (): void {
    // Redis is not running in CI; pretend it answers so only the database decides.
    $redis = Mockery::mock();
    $redis->shouldReceive('ping')->andReturn(true);
    Redis::shouldReceive('connection')->andReturn($redis);
});

it('answers liveness on /health', function (): void {
    $this->getJson('/health')->assertOk()->assertJson(['status' => 'ok']);
});

it('answers health on every API group', function (string $group): void {
    $this->getJson("/{$group}/v1/health")->assertOk()->assertJson(['status' => 'ok']);
})->with(['admin', 'customer', 'vendor']);

it('is ready when Postgres, Redis and the queue answer', function (): void {
    $this->getJson('/ready')
        ->assertJson(['checks' => ['database' => true, 'redis' => true, 'queue' => true]])
        ->assertOk();
});

it('is not ready when Postgres is down', function (): void {
    config(['database.connections.pgsql.port' => 1]);
    DB::purge('pgsql');

    $this->getJson('/ready')
        ->assertStatus(503)
        ->assertJsonPath('status', 'fail')
        ->assertJsonPath('checks.database', false);
});
