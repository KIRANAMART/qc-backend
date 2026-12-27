<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Listings;

/** One seller of one pack size to one place: we ourselves, or a vendor. */
final readonly class Offer
{
    /**
     * @param  string|null  $listingId  null = we sell it ourselves
     * @param  string|null  $vendorId  null = we sell it ourselves
     * @param  string  $sellerName  shop name of the vendor, or the name of our store
     * @param  string|null  $locationId  the vendor's shop, or null when our dark store delivers
     * @param  string|null  $storeId  our dark store, or null when it comes from the vendor's shop
     * @param  int|null  $deliveryMinutes  null while our store is closed
     */
    public function __construct(
        public ?string $listingId,
        public string $productId,
        public string $packSizeId,
        public ?string $vendorId,
        public string $sellerName,
        public ?string $locationId,
        public ?string $storeId,
        public ?int $deliveryMinutes,
        public bool $openNow,
        public int $pricePaise,
        public int $stock,
    ) {}

    public function inStock(): bool
    {
        return $this->stock > 0;
    }

    public function canSellNow(): bool
    {
        return $this->openNow && $this->inStock();
    }

    /** Our riders bring it. Also true for a vendor that keeps its stock in our store. */
    public function fromOurStore(): bool
    {
        return $this->storeId !== null;
    }
}
