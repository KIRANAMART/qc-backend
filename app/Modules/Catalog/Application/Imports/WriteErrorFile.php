<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Application\FileJobs\Csv;
use App\Modules\Catalog\Application\FileJobs\JobFiles;
use App\Modules\Catalog\Application\FileJobs\ProductColumns;
use App\Modules\Catalog\Domain\Enums\ImportProductStatus;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Domain\Models\ImportProblem;

/**
 * Every line that was not imported, as it was sent, with its number and what to correct. Staff correct it there and
 * import that file. Lines without a problem of their own are in it too, when another line of the product has one.
 */
final class WriteErrorFile
{
    public function __construct(private readonly JobFiles $files) {}

    /** @return bool is there a file? */
    public function __invoke(FileJob $job): bool
    {
        $left = $job->products()->where('status', ImportProductStatus::LeftOut);
        if ($left->doesntExist()) {
            return false;
        }

        $this->files->save($job, JobFiles::PROBLEMS, Csv::write($this->lines($job)));

        return true;
    }

    /** @return \Generator<int, list<string|int>> */
    private function lines(FileJob $job): \Generator
    {
        yield [...ProductColumns::REPORT, ...$job->columns];

        foreach ($job->products()->where('status', ImportProductStatus::LeftOut)->with('problems')->lazy(500) as $product) {
            $problems = $product->problems->groupBy('line');
            foreach ($product->rows as $row) {
                $own = $problems->get($row['line']);
                yield [
                    $row['line'],
                    $own === null
                        ? "Another line of this product has a problem (line {$product->problems->first()?->line})."
                        : $own->map(fn (ImportProblem $problem): string => ($problem->column === '' ? '' : "{$problem->column}: ").$problem->message)->implode(' | '),
                    ...array_map(fn (string $column): string => $row['cells'][$column] ?? '', $job->columns),
                ];
            }
        }
    }
}
