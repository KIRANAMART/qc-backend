<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use App\Modules\Catalog\Domain\Enums\ImportProductStatus;
use App\Modules\Catalog\Domain\Models\FileJob;

/** GET /admin/v1/catalog/imports/{import}. The page asks every few seconds while it runs. */
final class DescribeImport
{
    public function __construct(private readonly CountImport $count) {}

    public function __invoke(FileJob $job): ImportView
    {
        $unfinished = in_array($job->status, [FileJobStatus::Stopped, FileJobStatus::Failed], true);

        return new ImportView(
            $job,
            $job->counts ?? ($this->count)($job),
            $unfinished ? $job->products()->whereIn('status', [ImportProductStatus::Waiting, ImportProductStatus::Checked])->value('first_line') : null,
        );
    }
}
