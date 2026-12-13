<?php

declare(strict_types=1);

namespace App\Support\Outbox;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Queued every few seconds by the scheduler (routes/console.php); runs on Horizon queue "outbox". */
final class DispatchOutboxJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 60;

    public function __construct()
    {
        $this->onQueue('outbox');
    }

    public function handle(DispatchOutboxMessages $dispatch): void
    {
        $dispatch->handle();
    }
}
