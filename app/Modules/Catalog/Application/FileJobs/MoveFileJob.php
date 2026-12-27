<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\FileJobs;

use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use App\Modules\Catalog\Domain\Models\FileJob;
use Illuminate\Support\Facades\DB;

/** Moves a job from one status to the next, once: two clicks, or a click and a worker, never both win. */
final class MoveFileJob
{
    /**
     * @param  list<FileJobStatus>  $from
     * @param  array<string, mixed>  $fields
     * @return FileJob|null null when it was not in one of these statuses any more
     */
    public function __invoke(FileJob $job, array $from, FileJobStatus $to, array $fields = []): ?FileJob
    {
        return DB::transaction(function () use ($job, $from, $to, $fields): ?FileJob {
            $locked = FileJob::query()->lockForUpdate()->findOrFail($job->id);
            if (! in_array($locked->status, $from, true)) {
                return null;
            }
            $locked->fill([...$fields, 'status' => $to])->save();

            return $locked;
        });
    }
}
