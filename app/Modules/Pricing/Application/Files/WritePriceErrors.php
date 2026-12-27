<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Pricing\Domain\Enums\PriceFileRowStatus;
use App\Modules\Pricing\Domain\Models\PriceFile;
use App\Support\Files\Csv;
use Generator;

/** Every line that was left out, as it was sent, with its number and what to correct. Staff correct it there and send that file. */
final class WritePriceErrors
{
    public function __construct(private readonly PriceFileStorage $storage) {}

    /** @return bool is there a file? */
    public function __invoke(PriceFile $file): bool
    {
        if ($file->lines()->where('status', PriceFileRowStatus::LeftOut)->doesntExist()) {
            return false;
        }
        $this->storage->save($file, PriceFileStorage::PROBLEMS, Csv::write($this->lines($file)));

        return true;
    }

    /** @return Generator<int, list<string|int>> */
    private function lines(PriceFile $file): Generator
    {
        yield [...PriceFileColumns::REPORT, ...$file->columns];
        foreach ($file->lines()->where('status', PriceFileRowStatus::LeftOut)->orderBy('line')->orderBy('id')->lazy(500) as $row) {
            yield [$row->line, ($row->problem_column === null ? '' : "{$row->problem_column}: ").$row->problem, ...array_map(fn (string $column): string => $row->cells[$column] ?? '', $file->columns)];
        }
    }
}
