<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

/** Whether a typed number can be saved. */
final class CheckVendorCount
{
    /** @throws VendorStockException */
    public function __invoke(LockedListing $locked, VendorCount $count, bool $confirmUnusual): void
    {
        $item = $locked->mustNotBeStopped()->item;
        $now = $item->counted_at === null ? null : $item->on_hand;
        // Sent a second time, or somebody else typed the same: it is as the vendor wants it.
        if ($now === $count->onHand) {
            return;
        }
        if ($now !== $count->seenOnHand) {
            throw VendorStockException::changedMeanwhile($item);
        }
        if ($count->onHand < $item->reserved) {
            throw VendorStockException::belowReserved($item);
        }
        if (! $confirmUnusual && $count->onHand - $item->on_hand > (int) config('inventory.vendor_stock.large_increase')) {
            throw VendorStockException::needsConfirmation($item, $count->onHand);
        }
    }
}
