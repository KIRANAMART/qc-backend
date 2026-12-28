<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use App\Modules\Catalog\Contracts\PackSizes\SupplyFacts;
use App\Modules\Inventory\Domain\Enums\SupplyGroup;
use App\Modules\Inventory\Domain\IndianDay;

/** Which best before dates can be right for a product. */
final class BatchDates
{
    public static function isNeeded(SupplyFacts $facts): bool
    {
        return $facts->shelfLifeDays !== null || $facts->group !== SupplyGroup::Other->value;
    }

    /** Later than this is a typing mistake. */
    public static function latest(SupplyFacts $facts): string
    {
        return IndianDay::in($facts->shelfLifeDays === null ? (int) config('inventory.receipts.max_days_ahead') : $facts->shelfLifeDays + (int) config('inventory.receipts.date_slack_days'));
    }
}
