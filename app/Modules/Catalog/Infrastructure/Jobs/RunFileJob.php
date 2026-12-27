<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Jobs;

use App\Modules\Catalog\Application\Exports\RunExport;
use App\Modules\Catalog\Application\FileJobs\FailFileJob;
use App\Modules\Catalog\Application\Imports\RunImport;
use App\Modules\Catalog\Application\Imports\RunImportCheck;
use App\Modules\Catalog\Domain\Enums\FileJobKind;
use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Identity\Contracts\ActsAsStaff;
use App\Modules\Identity\Contracts\StaffMayNotAct;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Does the next piece of work of an import or export, in the name of who started it. Queue "files" has one worker, so
 * files wait for each other. A big import takes several runs: after catalog.files.work_seconds it goes to the back.
 */
final class RunFileJob implements ShouldQueue
{
    use Queueable;

    public const IMPORT_PERMISSIONS = ['catalog.import.create', 'catalog.products.create', 'catalog.products.edit'];

    public const EXPORT_PERMISSIONS = ['catalog.import.view'];

    public int $tries = 3;

    /** Below retry_after of the redis queue (90), else a second worker would start the same work. */
    public int $timeout = 80;

    public function __construct(public readonly string $fileJobId)
    {
        $this->onQueue('files');
    }

    /** @return list<int> seconds before the second and third try */
    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(ActsAsStaff $staff, RunImportCheck $check, RunImport $import, RunExport $export, FailFileJob $fail): void
    {
        $job = FileJob::query()->find($this->fileJobId);
        if ($job === null || ! $job->status->isWorking()) {
            // Stopped, or another run finished it.
            return;
        }

        try {
            $finished = $staff->run($job->created_by_id, $job->kind === FileJobKind::Import ? self::IMPORT_PERMISSIONS : self::EXPORT_PERMISSIONS,
                function () use ($job, $check, $import, $export): bool {
                    if ($job->kind === FileJobKind::Export) {
                        $export($job);

                        return true;
                    }

                    return $job->status === FileJobStatus::Checking ? $check($job) : $import($job);
                });
        } catch (StaffMayNotAct) {
            $fail($job->id, "{$job->created_by_name} may not do this any more. Someone else can send the file again.");

            return;
        }

        if (! $finished) {
            self::dispatch($this->fileJobId);
        }
    }

    public function failed(?Throwable $e): void
    {
        app(FailFileJob::class)($this->fileJobId, 'Something went wrong on our side. Try again; if it happens again, tell the technical team the number of this job.');
    }
}
