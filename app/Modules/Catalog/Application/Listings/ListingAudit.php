<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Partners\Contracts\VendorShop;

/**
 * Audit entries of what vendors do in the catalog. They carry the city, so its city head may read them. The actor column
 * holds staff ids, so the vendor user is in the changes, as in the Partners module.
 */
final class ListingAudit
{
    public function __construct(
        private readonly RecordAudit $audit,
        private readonly CurrentVendorUser $user,
    ) {}

    /**
     * One listing.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function listing(string $action, VendorShop $shop, VendorListing $listing, array $before = [], array $after = []): void
    {
        $this->record("vendor_listing.{$action}", 'vendor_listing', $listing->id, $shop, $before, [
            ...$after, 'pack_size_id' => $listing->variant_id, 'location_id' => $listing->location_id,
        ]);
    }

    /**
     * Something bigger, in one entry.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(string $action, string $type, string $id, VendorShop $shop, array $before = [], array $after = []): void
    {
        $after['vendor_id'] = $shop->id;
        if ($this->user->id() !== null) {
            $after['changed_by_vendor_user'] = $this->user->id();
        }

        $this->audit->record('catalog', $action, $type, $id, before: $before, after: $after, cityId: $shop->cityId);
    }
}
