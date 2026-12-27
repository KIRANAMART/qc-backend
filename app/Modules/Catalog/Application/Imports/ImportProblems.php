<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Domain\Models\ImportProblem;
use App\Modules\Catalog\Domain\Models\ImportProduct;

/** Saves the problems of a product. */
final class ImportProblems
{
    /** @param  list<LineProblem>  $problems */
    public static function save(ImportProduct $product, string $stage, array $problems): void
    {
        ImportProblem::query()->insert(array_map(fn (LineProblem $problem): array => self::row($product->file_job_id, $product->id, $stage, $problem), $problems));
    }

    /** @return array<string, int|string> */
    public static function row(string $jobId, string $productId, string $stage, LineProblem $problem): array
    {
        return [
            'id' => (new ImportProblem)->newUniqueId(),
            'import_product_id' => $productId,
            'file_job_id' => $jobId,
            'stage' => $stage,
            'line' => $problem->line,
            'column' => $problem->column,
            'value' => mb_substr($problem->value, 0, 200),
            'message' => mb_substr($problem->message, 0, 300),
        ];
    }
}
