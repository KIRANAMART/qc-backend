<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Domain\Models\VendorListing;

/**
 * The only place that makes listings: the vendor adds or copies them, or staff approve a request. One that exists is
 * skipped, never doubled. Nothing is on sale yet, price and stock are missing. Call it inside VendorTransaction.
 */
final class SaveListings
{
    public function __construct(private readonly RecordListingChange $event) {}

    /**
     * @param  list<array{variant_id: string, location_id: string|null}>  $wanted
     * @param  int|null  $max  listings the vendor may have; null = no limit
     */
    public function __invoke(string $vendorId, array $wanted, ?string $byId, ?string $byName, ?string $requestId = null, ?int $max = null): SavedListings
    {
        $key = fn (string $variantId, ?string $locationId): string => "{$variantId} {$locationId}";
        $existing = VendorListing::query()->where('vendor_id', $vendorId)->whereIn('variant_id', array_unique(array_column($wanted, 'variant_id')))
            ->get()->keyBy(fn (VendorListing $listing): string => $key($listing->variant_id, $listing->location_id));

        $rows = [];
        $there = [];
        foreach ($wanted as ['variant_id' => $variantId, 'location_id' => $locationId]) {
            $place = $key($variantId, $locationId);
            $listing = $existing->get($place);
            if ($listing !== null) {
                $there[$place] = $listing;

                continue;
            }
            $rows[$place] ??= [
                'id' => (new VendorListing)->newUniqueId(),
                'vendor_id' => $vendorId,
                'location_id' => $locationId,
                'variant_id' => $variantId,
                'product_request_id' => $requestId,
                'added_by_id' => $byId,
                'added_by_name' => $byName,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        if ($max !== null && $rows !== [] && VendorListing::query()->where('vendor_id', $vendorId)->count() + count($rows) > $max) {
            throw ListingException::tooMany($max);
        }

        VendorListing::query()->insert(array_values($rows));
        $added = VendorListing::query()->whereKey(array_column($rows, 'id'))->orderBy('id')->get()->all();
        ($this->event)($vendorId, 'added', $added);

        return new SavedListings(array_values($added), array_values($there));
    }
}
