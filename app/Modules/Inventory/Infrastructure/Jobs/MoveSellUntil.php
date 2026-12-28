<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Jobs;

use App\Modules\Inventory\Application\Batches\RecalculateSellUntil;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** After a change in the catalog. Safe to run twice. */
final class MoveSellUntil implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Below retry_after of the redis queue (90), else a second worker would start the same work. */
    public int $timeout = 80;

    /** @param  list<string>  $packSizeIds */
    public function __construct(public readonly array $packSizeIds)
    {
        $this->onQueue('default');
        // Its own transaction, so it never waits for stock while the catalog and prices are locked.
        $this->afterCommit();
    }

    /** @return list<int> seconds before the second and third try */
    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(RecalculateSellUntil $recalculate): void
    {
        $recalculate($this->packSizeIds);
    }
}
