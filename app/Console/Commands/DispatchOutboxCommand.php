<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Outbox\DispatchOutboxMessages;
use Illuminate\Console\Command;

/** Sends pending outbox messages now (the scheduler does this every 10 seconds). */
final class DispatchOutboxCommand extends Command
{
    protected $signature = 'outbox:dispatch';

    protected $description = 'Send pending outbox messages to the queue (SQS)';

    public function handle(DispatchOutboxMessages $dispatch): int
    {
        $this->info("Sent {$dispatch->handle()} outbox message(s).");

        return self::SUCCESS;
    }
}
