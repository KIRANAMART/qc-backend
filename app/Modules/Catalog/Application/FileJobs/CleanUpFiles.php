<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\FileJobs;

use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Domain\Models\ImportProduct;
use App\Modules\Catalog\Infrastructure\Jobs\RunFileJob;

/** Unfinished uploads after a day, files and rows after 30 days, jobs after 90, and jobs a dead worker left behind. */
final class CleanUpFiles
{
    private const LOST_AFTER_MINUTES = 15;

    public function __construct(private readonly JobFiles $files) {}

    /** @return array{uploads: int, files: int, jobs: int, restarted: int} */
    public function __invoke(): array
    {
        $counts = ['uploads' => 0, 'files' => 0, 'jobs' => 0, 'restarted' => 0];

        foreach (FileJob::query()->where('status', FileJobStatus::Uploading)->where('created_at', '<', now()->subDay())->lazyById() as $job) {
            $this->files->delete($job);
            $job->delete();
            $counts['uploads']++;
        }

        // Two runs of one job do no harm: each product is locked while it is saved.
        foreach (FileJob::query()->whereIn('status', [FileJobStatus::Checking, FileJobStatus::Running])->whereRaw('coalesce(worked_at, updated_at) < ?', [now()->subMinutes(self::LOST_AFTER_MINUTES)])->lazyById() as $job) {
            RunFileJob::dispatch($job->id);
            $counts['restarted']++;
        }

        $ended = FileJob::query()->whereNotIn('status', [FileJobStatus::Uploading, FileJobStatus::Checking, FileJobStatus::Running]);
        foreach ((clone $ended)->where('created_at', '<', now()->subDays((int) config('catalog.files.keep_job_days')))->lazyById() as $job) {
            $this->files->delete($job);
            $job->delete();
            $counts['jobs']++;
        }

        foreach ((clone $ended)->whereNull('cleaned_at')->where('created_at', '<', now()->subDays((int) config('catalog.files.keep_file_days')))->lazyById() as $job) {
            $this->files->delete($job);
            // Its problems go with it.
            ImportProduct::query()->where('file_job_id', $job->id)->delete();
            $job->update(['has_file' => false, 'has_error_file' => false, 'cleaned_at' => now()]);
            $counts['files']++;
        }

        return $counts;
    }
}
