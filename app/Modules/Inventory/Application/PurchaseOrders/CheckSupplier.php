<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Inventory\Domain\Models\Supplier;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/** Can we order from this supplier for this store? */
final class CheckSupplier
{
    /** @return string|null what is wrong */
    public static function problem(?Supplier $supplier, DarkStoreSummary $store): ?string
    {
        return match (true) {
            $supplier === null => 'This supplier does not exist.',
            ! $supplier->active => "{$supplier->name} is switched off.",
            $supplier->cities()->where('city_id', $store->cityId)->doesntExist() => "{$supplier->name} does not deliver to {$store->cityName}.",
            default => null,
        };
    }
}
