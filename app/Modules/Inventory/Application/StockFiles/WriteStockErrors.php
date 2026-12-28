<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Domain\Enums\StockFileRowStatus;
use App\Modules\Inventory\Domain\Models\StockFile;
use App\Support\Files\Csv;
use Generator;

/** Every row that was left out, as it was sent, with its number and what to correct. The vendor corrects it there and sends that file. */
final class WriteStockErrors
{
    public function __construct(private readonly StockFileStorage $storage) {}

    /** @return bool is there a file? */
    public function __invoke(StockFile $file): bool
    {
        if ($file->lines()->where('status', StockFileRowStatus::LeftOut)->doesntExist()) {
            return false;
        }
        $this->storage->save($file, StockFileStorage::PROBLEMS, Csv::write($this->lines($file)));

        return true;
    }

    /** @return Generator<int, list<string|int>> */
    private function lines(StockFile $file): Generator
    {
        yield [...StockFileColumns::REPORT, ...$file->columns];
        foreach ($file->lines()->where('status', StockFileRowStatus::LeftOut)->orderBy('line')->lazy(500) as $row) {
            yield [$row->line, ($row->problem_column === null ? '' : "{$row->problem_column}: ").$row->problem, ...array_map(fn (string $column): string => $row->cells[$column] ?? '', $file->columns)];
        }
    }
}
