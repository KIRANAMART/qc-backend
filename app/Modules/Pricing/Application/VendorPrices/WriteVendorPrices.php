<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\VendorPrices;

use App\Modules\Catalog\Contracts\Listings\MarksListingsReady;
use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Pricing\Application\History\RecordPriceChanges;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Domain\Models\VendorPrice;

/** The only place that saves prices of vendors, each with its history line and event. Call it inside PriceTransaction. */
final class WriteVendorPrices
{
    public function __construct(
        private readonly RecordPriceChanges $record,
        private readonly MarksListingsReady $ready,
        private readonly FindsVendorShops $shops,
    ) {}

    /** @param  list<VendorPriceWrite>  $writes */
    public function __invoke(array $writes, Author $author): void
    {
        $rows = $changes = $first = [];
        $now = now();
        $shops = $this->shops->byIds(array_values(array_unique(array_map(fn (VendorPriceWrite $write): string => $write->listing->vendorId, $writes))));
        foreach ($writes as $write) {
            [$row, $listing] = [$write->row, $write->listing];
            $mrp = (int) $listing->mrpPaise;
            $moved = $row?->price_paise !== $write->pricePaise;
            if (! $moved && $row->mrp_paise === $mrp) {
                continue;
            }
            $rows[] = [
                'id' => $row->id ?? (new VendorPrice)->newUniqueId(),
                'listing_id' => $listing->id, 'vendor_id' => $listing->vendorId, 'location_id' => $listing->locationId, 'pack_size_id' => $listing->packSizeId, 'product_id' => $listing->productId,
                // A price that only came down with the MRP, or stayed, says nothing about new packs.
                'price_paise' => $write->pricePaise, 'mrp_paise' => $author->source === PriceSource::Mrp ? min($mrp, $row->mrp_paise ?? $mrp) : $mrp, 'started_at' => $moved ? $now : $row->started_at,
                'updated_by_id' => $author->id, 'updated_by_name' => $author->name, 'version' => ($row->version ?? 0) + 1, 'created_at' => $row->created_at ?? $now, 'updated_at' => $now,
            ];
            if ($row === null) {
                $first[] = $listing->id;
            }
            if ($moved) {
                $changes[] = [
                    'store_id' => null, 'listing_id' => $listing->id, 'vendor_id' => $listing->vendorId, 'location_id' => $listing->locationId, 'city_id' => ($shops[$listing->vendorId] ?? null)?->cityId,
                    'product_id' => $listing->productId, 'pack_size_id' => $listing->packSizeId,
                    'old_price_paise' => $row?->price_paise, 'new_price_paise' => $write->pricePaise, 'mrp_paise' => $mrp, 'rule_id' => null, 'rule_name' => null, 'note' => null,
                ];
            }
        }
        foreach (array_chunk($rows, 500) as $some) {
            VendorPrice::query()->upsert($some, ['listing_id']);
        }
        if ($first !== []) {
            $this->ready->priceSet($first);
        }
        ($this->record)($changes, $author);
    }
}
