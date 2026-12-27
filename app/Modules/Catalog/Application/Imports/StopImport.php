<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Application\FileJobs\FileJobAudit;
use App\Modules\Catalog\Application\FileJobs\FileJobException;
use App\Modules\Catalog\Application\FileJobs\MoveFileJob;
use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use App\Modules\Catalog\Domain\Models\FileJob;

/** POST /admin/v1/catalog/imports/{import}/stop. The worker notices it within about a second; saved products stay. */
final class StopImport
{
    public function __construct(
        private readonly MoveFileJob $move,
        private readonly FileJobAudit $audit,
    ) {}

    public function __invoke(FileJob $job): FileJob
    {
        $stopped = ($this->move)($job, [FileJobStatus::Running], FileJobStatus::Stopped, ['finished_at' => now()]);
        if ($stopped !== null) {
            $this->audit->stopped($stopped);

            return $stopped;
        }

        return ($this->move)($job, [FileJobStatus::Uploading, FileJobStatus::Checking, FileJobStatus::Checked], FileJobStatus::Cancelled, ['finished_at' => now()])
            ?? throw FileJobException::wrongMoment($job->refresh(), 'be stopped');
    }
}
