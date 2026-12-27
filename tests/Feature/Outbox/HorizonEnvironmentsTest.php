<?php

declare(strict_types=1);

use Illuminate\Support\Str;

/** @return list<string> The queues that `php artisan horizon` works on when APP_ENV has this value. */
function queuesWorkedOnIn(string $environment): array
{
    /** @var array<string, array<string, array<string, mixed>>> $environments */
    $environments = config('horizon.environments');

    // Horizon takes the first name that fits, "*" fits every name.
    $supervisors = collect($environments)->first(fn (array $options, string $name): bool => Str::is($name, $environment)) ?? [];

    return collect(array_keys($supervisors))
        ->flatMap(fn (string $name): array => config("horizon.defaults.{$name}.queue"))
        ->sort()->values()->all();
}

it('works on every queue in every environment', function (string $environment): void {
    expect(queuesWorkedOnIn($environment))->toBe(['default', 'files', 'media', 'outbox']);
})->with(['local', 'dev', 'staging', 'prod', 'production']);
