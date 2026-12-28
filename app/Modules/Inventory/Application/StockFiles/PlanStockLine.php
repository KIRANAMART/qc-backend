<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Application\VendorStock\ListingStock;
use App\Modules\Inventory\Application\VendorStock\VendorStockException;

/** Compares the cells of a line with the stock of now. */
final class PlanStockLine
{
    /**
     * @param  array<string, string>  $cells
     *
     * @throws CellProblem
     */
    public function __invoke(ListingStock $stock, array $cells): StockLinePlan
    {
        $max = (int) config('inventory.vendor_stock.max_pieces');
        $typed = self::number('stock', $cells['stock'], $max);
        $downloaded = self::number('stock_now', $cells['stock_now'] ?? '', $max);
        $now = $stock->counted() ? $stock->onHand() : null;
        // Rows nobody touched since the download stay as they are, also when something was packed meanwhile.
        $new = $typed === $downloaded || $typed === $now ? null : $typed;
        if ($new !== null && $new < $stock->reserved()) {
            throw new CellProblem('stock', VendorStockException::belowReservedText($stock->reserved()));
        }
        $soldOut = $this->soldOut($cells['sold_out'] ?? '', $stock, $new);
        [$changesLowAt, $lowAt] = $this->lowAt($cells['low_at'] ?? '', $stock->level?->low_at);
        $isSoldOut = $soldOut ?? $stock->soldOut() !== null;

        return new StockLinePlan($new, $soldOut, $changesLowAt, $lowAt, $isSoldOut ? 0 : ($new ?? $now ?? 0) - $stock->reserved(), match (true) {
            $new === null => null,
            $downloaded !== null && $now !== null && $downloaded !== $now => 'moved',
            $new - ($now ?? 0) > (int) config('inventory.vendor_stock.large_increase') => 'large',
            default => null,
        });
    }

    private function soldOut(string $cell, ListingStock $stock, ?int $new): ?bool
    {
        $wanted = match (mb_strtolower($cell)) {
            '' => null,
            'yes' => true,
            'no' => false,
            default => throw new CellProblem('sold_out', 'Write yes or no, or leave it empty'),
        };
        if ($wanted === true && $new === null && ! $stock->counted()) {
            throw new CellProblem('sold_out', 'Type how many are on the shelf first');
        }

        return $wanted === ($stock->soldOut() !== null) ? null : $wanted;
    }

    /** @return array{0: bool, 1: int|null} does it change, and to what */
    private function lowAt(string $cell, ?int $now): array
    {
        if (mb_strtolower($cell) === StockFileColumns::NO_LEVEL) {
            return [$now !== null, null];
        }
        $level = self::number('low_at', $cell, (int) config('inventory.vendor_stock.max_level'));

        return $level === null || $level === $now ? [false, null] : [true, $level];
    }

    /** Null for an empty cell. */
    private static function number(string $column, string $cell, int $max): ?int
    {
        if ($cell === '') {
            return null;
        }
        // Excel writes 12.0 when a column was formatted as a number.
        if (preg_match('/\A(\d{1,9})(?:\.0+)?\z/', $cell, $match) !== 1 || (int) $match[1] > $max) {
            throw new CellProblem($column, 'Write a whole number from 0 to '.number_format($max).', like 24');
        }

        return (int) $match[1];
    }
}
