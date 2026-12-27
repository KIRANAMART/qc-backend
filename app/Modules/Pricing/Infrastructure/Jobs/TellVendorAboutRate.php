<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Infrastructure\Jobs;

use App\Modules\Pricing\Application\Commission\TellVendorsAboutRate;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

/** One vendor per job, tried once: a second try could send the SMS twice. */
final class TellVendorAboutRate implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct(
        public readonly string $vendorId,
        public readonly int $oldBps,
        public readonly int $newBps,
        public readonly string $changedAt,
    ) {}

    public function handle(TellVendorsAboutRate $tell): void
    {
        $tell->send($this->vendorId, $this->oldBps, $this->newBps, Carbon::parse($this->changedAt));
    }
}
