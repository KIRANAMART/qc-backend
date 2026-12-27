<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Exports;

use App\Modules\Catalog\Application\FileJobs\FileJobAudit;
use App\Modules\Catalog\Application\FileJobs\FileJobException;
use App\Modules\Catalog\Domain\Enums\FileJobKind;
use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Infrastructure\Jobs\RunFileJob;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/catalog/exports. */
final class CreateExport
{
    public function __construct(
        private readonly ExportedProducts $products,
        private readonly CurrentStaffMember $staff,
        private readonly FileJobAudit $audit,
    ) {}

    public function __invoke(ExportFilters $filters): FileJob
    {
        $rows = $this->products->count($filters)['rows'];
        if ($rows > (int) config('catalog.files.max_export_rows')) {
            throw FileJobException::tooManyRows($rows);
        }

        return DB::transaction(function () use ($filters, $rows): FileJob {
            $job = FileJob::query()->create([
                'kind' => FileJobKind::Export,
                'status' => FileJobStatus::Running,
                'file_name' => ($filters->onlyPrices ? 'prices-' : 'products-').now('Asia/Kolkata')->format('Y-m-d-Hi').'.csv',
                'options' => $filters->toArray(),
                'rows' => $rows,
                'created_by_id' => $this->staff->id(),
                'created_by_name' => $this->staff->name(),
                'started_at' => now(),
            ])->refresh();
            $this->audit->started($job);
            RunFileJob::dispatch($job->id)->afterCommit();

            return $job;
        });
    }
}
