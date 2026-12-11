<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Throwable;

/**
 * Readiness probe: the pod gets traffic only when Postgres, Redis and the queue answer.
 */
final class ReadinessController
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->passes(fn () => DB::select('select 1')),
            'redis' => $this->passes(fn () => Redis::connection()->ping()),
            'queue' => $this->passes(fn () => Queue::size()),
        ];

        $ready = ! in_array(false, $checks, true);

        return response()->json(
            ['status' => $ready ? 'ok' : 'fail', 'checks' => $checks],
            $ready ? 200 : 503,
        );
    }

    private function passes(callable $probe): bool
    {
        try {
            $probe();

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
