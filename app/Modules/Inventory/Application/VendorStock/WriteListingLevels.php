<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Inventory\Domain\Models\ListingLevel;

/** Saves low stock levels, typed or from a file. */
final class WriteListingLevels
{
    /** @param  array<string, int|null>  $levels  listing id => level, null = no warning */
    public function __invoke(string $vendorId, array $levels, VendorActor $by): void
    {
        $now = now();
        $rows = $none = [];
        foreach ($levels as $id => $level) {
            if ($level === null) {
                $none[] = $id;
            } else {
                $rows[] = ['listing_id' => $id, 'vendor_id' => $vendorId, 'low_at' => $level, 'changed_by_name' => $by->name, 'created_at' => $now, 'updated_at' => $now];
            }
        }
        ListingLevel::query()->where('vendor_id', $vendorId)->whereIn('listing_id', $none)->delete();
        ListingLevel::query()->upsert($rows, ['listing_id'], ['low_at', 'changed_by_name', 'updated_at']);
    }
}
