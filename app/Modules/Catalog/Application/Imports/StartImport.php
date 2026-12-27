<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Application\FileJobs\FileJobAudit;
use App\Modules\Catalog\Application\FileJobs\FileJobException;
use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use App\Modules\Catalog\Domain\Enums\ImportProductStatus;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Infrastructure\Jobs\RunFileJob;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/catalog/imports/{import}/start: after the check, or to go on after a stop or an error. */
final class StartImport
{
    public function __construct(
        private readonly CurrentStaffMember $staff,
        private readonly FileJobAudit $audit,
    ) {}

    public function __invoke(FileJob $job): FileJob
    {
        return DB::transaction(function () use ($job): FileJob {
            $locked = FileJob::query()->lockForUpdate()->findOrFail($job->id);
            $goOn = $locked->started_at !== null && $locked->cleaned_at === null && in_array($locked->status, [FileJobStatus::Stopped, FileJobStatus::Failed], true);
            if ($locked->status === FileJobStatus::Running) {
                // A second click.
                return $locked;
            }
            if (! $goOn && $locked->status !== FileJobStatus::Checked) {
                throw FileJobException::wrongMoment($locked, 'be started');
            }
            // Going on is fine later too: a product that changed since the check is left out.
            if (! $goOn && ($locked->checked_at === null || $locked->checked_at->lt(now()->subHours((int) config('catalog.files.check_hours'))))) {
                throw FileJobException::checkTooOld();
            }
            if ($locked->products()->where('status', ImportProductStatus::Checked)->doesntExist()) {
                throw FileJobException::nothingToImport();
            }

            $locked->fill([
                'status' => FileJobStatus::Running, 'started_at' => $locked->started_at ?? now(), 'finished_at' => null, 'worked_at' => null, 'problem' => null, 'counts' => null,
                // The job works in the name of who pressed the button.
                'created_by_id' => $this->staff->id(), 'created_by_name' => $this->staff->name(),
            ])->save();
            $this->audit->started($locked);
            RunFileJob::dispatch($locked->id)->afterCommit();

            return $locked;
        });
    }
}
