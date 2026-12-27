<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\VendorPrices;

use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Catalog\Contracts\Listings\ListingSummary;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Application\Shared\PriceTransaction;
use App\Modules\Pricing\Domain\Models\VendorPrice;

/**
 * What the catalog says goes before the price of a vendor: above a lower MRP it comes down, and the vendor gets an SMS;
 * brands sold at MRP only cost the MRP. It never goes above the MRP of the packs the vendor had when it set the price.
 */
final class SyncVendorPrices
{
    public function __construct(
        private readonly FindsListings $listings,
        private readonly PriceTransaction $transaction,
        private readonly WriteVendorPrices $write,
        private readonly TellVendorAboutPrices $tell,
    ) {}

    /** @param  list<string>  $packSizeIds */
    public function packSizes(array $packSizeIds, Author $by): void
    {
        $this->listings($this->listings->ofPackSizes($packSizeIds), $by);
    }

    /** @param  array<string, ListingSummary>  $listings */
    public function listings(array $listings, Author $by): void
    {
        $listings = array_filter($listings, fn (ListingSummary $listing): bool => $listing->mrpPaise !== null);
        if ($listings === []) {
            return;
        }
        $this->transaction->run(function () use ($listings, $by): void {
            $rows = VendorPrice::query()->whereIn('listing_id', array_keys($listings))->get()->keyBy('listing_id');
            $writes = $lowered = [];
            foreach ($listings as $id => $listing) {
                $row = $rows->get($id);
                $highest = min((int) $listing->mrpPaise, $row->mrp_paise ?? PHP_INT_MAX);
                $price = $listing->packSize->soldAtMrpOnly() ? $highest : ($row === null ? null : min($row->price_paise, $highest));
                if ($price === null || $price === $row?->price_paise) {
                    continue;
                }
                $writes[] = $write = new VendorPriceWrite($listing, $row, $price);
                if ($row !== null && $price < $row->price_paise) {
                    $lowered[] = $write;
                }
            }
            ($this->write)($writes, $by);
            $this->tell->lowered($lowered);
        });
    }
}
