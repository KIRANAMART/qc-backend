<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Listings;

/** One vendor selling one pack size to one place. */
final readonly class Offer
{
    /**
     * @param  string|null  $locationId  the vendor's shop, or null when our dark store delivers
     * @param  string|null  $storeId  our dark store, or null when it comes from the vendor's shop
     * @param  int|null  $deliveryMinutes  null while our store is closed
     */
    public function __construct(
        public string $listingId,
        public string $productId,
        public string $packSizeId,
        public string $vendorId,
        public string $shopName,
        public ?string $locationId,
        public ?string $storeId,
        public ?int $deliveryMinutes,
        public bool $openNow,
        public int $pricePaise,
        public int $stock,
    ) {}

    public function canSellNow(): bool
    {
        return $this->openNow && $this->stock > 0;
    }
}
