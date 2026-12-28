<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Shared;

use App\Http\Api\ProblemException;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Domain\Models\StockItem;

/** Business rule errors of stock, adjustments and counts (docs/stock.md). */
final class StockException extends ProblemException
{
    /** @return array{on_hand: int, reserved: int, available: int} */
    private static function numbers(StockItem $item): array
    {
        return ['on_hand' => $item->on_hand, 'reserved' => $item->reserved, 'available' => $item->available()];
    }

    public static function notAvailable(StockItem $item): self
    {
        $reserved = $item->reserved > 0 ? " The other {$item->reserved} are reserved." : '';

        return new self(409, 'STOCK_NOT_AVAILABLE', "Only {$item->available()} can be taken out.{$reserved}", extensions: self::numbers($item));
    }

    public static function notInBatch(StockBatch $batch): self
    {
        return new self(409, 'BATCH_NOT_ENOUGH', "Only {$batch->pieces} pieces of this batch are left.", extensions: ['pieces' => $batch->pieces]);
    }

    public static function batchChangedByOthers(): self
    {
        return new self(409, 'BATCH_VERSION_CONFLICT', 'Somebody else changed this batch a moment ago. Nothing was saved. Load it again.');
    }

    public static function changedMeanwhile(StockItem $item): self
    {
        return new self(409, 'STOCK_CHANGED', 'The stock changed while you were typing. Check the new numbers and save again.', extensions: self::numbers($item));
    }

    /** @param  non-empty-list<StockItem>  $items */
    public static function levelChangedByOthers(array $items): self
    {
        return new self(409, 'STOCK_LEVEL_VERSION_CONFLICT', ($items[0]->level_changed_by_name ?? 'Someone else').' changed this level a moment ago. Nothing was saved. Load the new level and try again.', extensions: [
            'changed_by' => $items[0]->level_changed_by_name, 'stock_item_ids' => array_map(fn (StockItem $item): string => $item->id, $items),
        ]);
    }

    public static function stillThere(StockItem $item): self
    {
        return new self(409, 'STOCK_STILL_THERE', "{$item->on_hand} pieces are still on hand. Take them out first.", extensions: self::numbers($item));
    }

    public static function keyReused(): self
    {
        return new self(409, 'IDEMPOTENCY_KEY_REUSED', 'This key belongs to another adjustment. Use a new one.');
    }

    public static function adjustmentDecided(StockAdjustment $adjustment): self
    {
        return new self(409, 'ADJUSTMENT_ALREADY_DECIDED', ($adjustment->decided_by_name ?? 'Someone else').' decided this adjustment already.', extensions: [
            'status' => $adjustment->status->value, 'decided_by' => $adjustment->decided_by_name, 'decided_at' => $adjustment->decided_at?->toIso8601String(),
        ]);
    }

    public static function ownAdjustment(): self
    {
        return new self(403, 'ADJUSTMENT_IS_YOURS', 'You made this adjustment. Somebody else has to approve or reject it.');
    }

    public static function cannotReverse(StockAdjustment $adjustment): self
    {
        return new self(409, 'ADJUSTMENT_NOT_REVERSIBLE', 'Only a saved adjustment can be reversed, and only once.', extensions: ['status' => $adjustment->status->value]);
    }

    public static function reverseNeedsApprover(): self
    {
        return new self(403, 'ADJUSTMENT_NEEDS_APPROVER', 'This adjustment is so large that only staff who may approve adjustments can reverse it.');
    }

    public static function countedAlready(StockCount $count, int $products): self
    {
        return new self(409, 'COUNT_OVERLAPS', ($products === 1 ? '1 product is' : "{$products} products are")." being counted already in {$count->displayNumber()}, {$count->title}, by {$count->created_by_name}.", extensions: [
            'count' => ['id' => $count->id, 'number' => $count->displayNumber(), 'title' => $count->title, 'started_by_name' => $count->created_by_name, 'started_at' => $count->created_at->toIso8601String()],
        ]);
    }

    public static function tooManyCounts(int $limit): self
    {
        return new self(409, 'COUNT_LIMIT_REACHED', "This store has {$limit} open counts. Finish or cancel one first.", extensions: ['limit' => $limit]);
    }

    public static function nothingToCount(): self
    {
        return new self(409, 'COUNT_IS_EMPTY', 'There is no product to count here.');
    }

    public static function countNotOpen(StockCount $count): self
    {
        return new self(409, 'COUNT_NOT_COUNTING', "{$count->displayNumber()} is not being counted any more.", extensions: ['status' => $count->status->value]);
    }

    public static function nothingCounted(): self
    {
        return new self(409, 'COUNT_NOTHING_COUNTED', 'Nothing is counted yet. Count at least one product, or cancel the count.');
    }

    public static function notAllCounted(int $left): self
    {
        return new self(409, 'COUNT_NOT_COMPLETE', ($left === 1 ? '1 product is' : "{$left} products are").' not counted yet. Send it again with leave_uncounted to finish without them.', extensions: ['left' => $left]);
    }

    public static function countDecided(StockCount $count): self
    {
        return new self(409, 'COUNT_ALREADY_DECIDED', $count->decided_by_name === null ? "{$count->displayNumber()} is not waiting for a review." : "{$count->decided_by_name} decided this count already.", extensions: [
            'status' => $count->status->value, 'decided_by' => $count->decided_by_name, 'decided_at' => $count->decided_at?->toIso8601String(),
        ]);
    }

    public static function ownCount(): self
    {
        return new self(403, 'COUNT_IS_YOURS', 'You counted here yourself. Somebody else has to approve or reject this count.');
    }

    /** @param  list<array{line_id: string, product: string|null, counted: int, reserved: int}>  $lines */
    public static function reservedInTheWay(array $lines): self
    {
        return new self(409, 'COUNT_LINES_BLOCKED', 'For '.count($lines).' product(s) more pieces are promised to orders than would be left. Pack or correct these orders first, or have them counted again.', extensions: ['lines' => $lines]);
    }
}
