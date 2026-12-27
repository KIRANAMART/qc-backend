<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\FileJobs;

use App\Modules\Catalog\Application\Shared\CatalogAudit;
use App\Modules\Catalog\Domain\Enums\FileJobKind;
use App\Modules\Catalog\Domain\Models\FileJob;

/** Who imported or took out what. Each product of an import also has its own entry. */
final class FileJobAudit
{
    public function __construct(private readonly CatalogAudit $audit) {}

    public function started(FileJob $job): void
    {
        $this->audit->record($job->kind === FileJobKind::Import ? 'import.started' : 'export.created', 'file_job', $job->id,
            after: ['number' => $job->displayNumber(), 'file_name' => $job->file_name, 'rows' => $job->rows, ...$job->options]);
    }

    public function stopped(FileJob $job): void
    {
        $this->audit->record('import.stopped', 'file_job', $job->id, after: ['number' => $job->displayNumber(), 'file_name' => $job->file_name]);
    }

    public function finished(FileJob $job): void
    {
        $this->audit->record('import.finished', 'file_job', $job->id, after: ['number' => $job->displayNumber(), 'file_name' => $job->file_name, ...($job->counts ?? [])]);
    }
}
