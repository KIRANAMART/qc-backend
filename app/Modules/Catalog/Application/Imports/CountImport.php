<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Domain\Models\ImportProduct;

/** The numbers of an import, counted from its products. Saved with the job when it ends, because the products are deleted later. */
final class CountImport
{
    /** @return array{products: int, checked: int, new: int, changed: int, unchanged: int, drafts: int, left_out: int, left_out_rows: int, saved: int, lower_mrps: int} */
    public function __invoke(FileJob $job): array
    {
        $counts = ImportProduct::query()->where('file_job_id', $job->id)->toBase()->selectRaw("count(*) as products,
            count(*) filter (where status <> 'waiting') as checked,
            count(*) filter (where status in ('checked', 'saved') and action = 'create') as new,
            count(*) filter (where status in ('checked', 'saved') and action = 'change') as changed,
            count(*) filter (where status = 'unchanged') as unchanged,
            count(*) filter (where status in ('checked', 'saved') and draft) as drafts,
            count(*) filter (where status = 'left_out') as left_out,
            coalesce(sum(row_count) filter (where status = 'left_out'), 0) as left_out_rows,
            count(*) filter (where status = 'saved') as saved,
            coalesce(sum(lower_mrps) filter (where status in ('checked', 'saved')), 0) as lower_mrps")->first();

        $numbers = array_map(intval(...), (array) $counts);

        /** @var array{products: int, checked: int, new: int, changed: int, unchanged: int, drafts: int, left_out: int, left_out_rows: int, saved: int, lower_mrps: int} $numbers */
        return $numbers;
    }
}
