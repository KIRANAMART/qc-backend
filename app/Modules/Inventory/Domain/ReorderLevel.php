<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain;

use App\Modules\Inventory\Domain\Enums\LowStockStatus;
use App\Modules\Inventory\Domain\Enums\StockStatus;

/** Whether stock is low, and how much to order. The only place with these rules. */
final class ReorderLevel
{
    /** Exactly at the level counts as low. */
    public static function status(int $available, ?int $level): StockStatus
    {
        return match (true) {
            $available <= 0 => StockStatus::Out,
            $level !== null && $available <= $level => StockStatus::Low,
            default => StockStatus::InStock,
        };
    }

    /** The same with what is on order, for a product that is low or out. */
    public static function lowStatus(int $available, ?int $level, int $onOrder): LowStockStatus
    {
        return match (true) {
            $onOrder > 0 && $available + $onOrder > ($level ?? 0) => LowStockStatus::EnoughOrdered,
            $available <= 0 => LowStockStatus::Out,
            default => LowStockStatus::Low,
        };
    }

    /** Fills the shelf to twice the level. Null without a level: nobody said how much is enough. */
    public static function suggestedOrder(int $available, ?int $level, int $onOrder): ?int
    {
        if ($level === null) {
            return null;
        }

        return $available + $onOrder > $level ? 0 : 2 * $level - $available - $onOrder;
    }
}
