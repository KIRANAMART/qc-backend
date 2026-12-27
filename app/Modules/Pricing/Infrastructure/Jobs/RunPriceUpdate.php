<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Infrastructure\Jobs;

use App\Modules\Pricing\Application\Prices\ContinuePriceUpdate;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Works many prices out again, some pack sizes at a time. A big one goes to the back of the queue between its parts. */
final class RunPriceUpdate implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Below retry_after of the redis queue (90), else a second worker would start the same work. */
    public int $timeout = 80;

    public function __construct(public readonly string $priceUpdateId)
    {
        $this->onQueue('default');
    }

    /** @return list<int> seconds before the second and third try */
    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(ContinuePriceUpdate $continue): void
    {
        if (! $continue($this->priceUpdateId)) {
            self::dispatch($this->priceUpdateId);
        }
    }
}
