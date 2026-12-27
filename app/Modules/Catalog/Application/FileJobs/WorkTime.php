<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\FileJobs;

use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use App\Modules\Catalog\Domain\Models\FileJob;

/**
 * How long a run of a job may go on. Between two products it asks: is there time left, and did nobody press Stop? It also
 * leaves a sign of life, so the clean-up knows which jobs got lost.
 */
final class WorkTime
{
    private readonly float $until;

    private float $nextLook = 0;

    public function __construct(
        private readonly FileJob $job,
        private readonly FileJobStatus $working,
    ) {
        $this->until = microtime(true) + (int) config('catalog.files.work_seconds');
    }

    public function isOver(): bool
    {
        $now = microtime(true);
        if ($now >= $this->nextLook) {
            $this->nextLook = $now + 1;
            $stillWorking = FileJob::query()->whereKey($this->job->id)->where('status', $this->working)->toBase()->update(['worked_at' => now()]);
            if ($stillWorking === 0) {
                return true;
            }
        }

        return $now >= $this->until;
    }
}
