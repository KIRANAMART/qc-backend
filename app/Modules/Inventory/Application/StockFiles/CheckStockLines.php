<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Catalog\Contracts\Listings\ListingSearch;
use App\Modules\Inventory\Application\VendorStock\ListingStock;
use App\Modules\Inventory\Application\VendorStock\LoadVendorStock;
use App\Modules\Inventory\Domain\Enums\StockFileRowStatus;
use App\Modules\Inventory\Domain\Models\StockFile;
use App\Modules\Inventory\Domain\Models\StockFileRow;
use App\Modules\Partners\Contracts\VendorShop;

/** Compares every line with the products and numbers of now. Changes no stock. */
final class CheckStockLines
{
    private const CHUNK = 500;

    public function __construct(
        private readonly LoadVendorStock $load,
        private readonly MatchStockLines $match,
        private readonly PlanStockLine $plan,
    ) {}

    /**
     * Inside a transaction. Replaces the rows of an earlier check.
     *
     * @param  array<int, array<string, string>>  $lines
     */
    public function __invoke(StockFile $file, VendorShop $shop, array $lines): void
    {
        $found = ($this->match)($file, $lines, ($this->load)($shop, new ListingSearch(locationId: $file->location_id)));
        $file->lines()->delete();
        $rows = [];
        foreach ($lines as $line => $cells) {
            $rows[] = ['stock_file_id' => $file->id, 'line' => $line, 'cells' => json_encode($cells, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), ...$this->row($found[$line], $cells)];
        }
        foreach (array_chunk($rows, self::CHUNK) as $some) {
            StockFileRow::query()->insert($some);
        }
    }

    /**
     * @param  array<string, string>  $cells
     * @return array<string, mixed>
     */
    private function row(ListingStock|CellProblem $stock, array $cells): array
    {
        $row = ['listing_id' => null, 'old_on_hand' => null, 'new_on_hand' => null, 'sold_out' => null, 'changes_low_at' => false, 'low_at' => null, 'to_sell' => null, 'look_again' => null, 'problem_column' => null, 'problem' => null];
        try {
            if ($stock instanceof CellProblem) {
                throw $stock;
            }
            $row = [...$row, 'listing_id' => $stock->listing->id, 'old_on_hand' => $stock->counted() ? $stock->onHand() : null];
            if ($stock->listing->stopped()) {
                throw new CellProblem('sku', 'We took this product off sale, so its stock can\'t be changed');
            }
            $plan = ($this->plan)($stock, $cells);
        } catch (CellProblem $problem) {
            return [...$row, 'status' => StockFileRowStatus::LeftOut->value, 'problem_column' => $problem->column, 'problem' => mb_substr($problem->getMessage(), 0, 300)];
        }

        return [
            ...$row, 'status' => ($plan->changesNothing() ? StockFileRowStatus::Unchanged : StockFileRowStatus::Checked)->value,
            'new_on_hand' => $plan->onHand, 'sold_out' => $plan->soldOut, 'changes_low_at' => $plan->changesLowAt, 'low_at' => $plan->lowAt, 'to_sell' => $plan->toSell, 'look_again' => $plan->lookAgain,
        ];
    }
}
