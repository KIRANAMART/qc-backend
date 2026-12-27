<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\FileJobs;

use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use App\Modules\Catalog\Domain\Models\FileJob;

/** A job that can't go on. What an import saved until then stays. */
final class FailFileJob
{
    public function __construct(
        private readonly MoveFileJob $move,
        private readonly TellStarter $tell,
    ) {}

    public function __invoke(string $id, string $problem): void
    {
        $job = FileJob::query()->find($id);
        $failed = $job === null ? null : ($this->move)($job, [FileJobStatus::Checking, FileJobStatus::Running], FileJobStatus::Failed, ['problem' => $problem, 'finished_at' => now()]);
        if ($failed !== null) {
            $this->tell->about($failed);
        }
    }
}
