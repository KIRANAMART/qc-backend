<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain;

use Carbon\CarbonImmutable;

/**
 * The last day customers may get a batch: 30% of the shelf life before the best before date, at most 45 days before it.
 * Nobody confirmed the rule yet (KAN-497).
 */
final class SellUntil
{
    /**
     * @param  string  $expiresOn  Y-m-d
     * @param  int|null  $shelfLifeDays  null = the catalog does not know it, then the 45 days count
     * @return string Y-m-d
     */
    public static function of(string $expiresOn, ?int $shelfLifeDays): string
    {
        $most = (int) config('inventory.batches.max_days_before_expiry');
        $percent = (int) config('inventory.batches.shelf_life_percent');
        $days = $shelfLifeDays === null ? $most : min($most, (int) ceil($shelfLifeDays * $percent / 100));

        return CarbonImmutable::parse($expiresOn)->subDays($days)->format('Y-m-d');
    }
}
