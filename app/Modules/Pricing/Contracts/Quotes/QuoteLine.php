<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Quotes;

/** One item of a bill. The amounts are for one piece, with GST. */
final readonly class QuoteLine
{
    /**
     * @param  string|null  $listingId  null = we sell it ourselves
     * @param  string|null  $vendorId  null = we sell it ourselves
     * @param  string|null  $locationId  the vendor's shop that delivers it, or null when our dark store does
     * @param  string|null  $storeId  our dark store that delivers it, or null when the vendor's shop does
     * @param  int|null  $pricePaise  null when nobody sells it there
     * @param  int|null  $mrpPaise  null for loose items and when nobody sells it there
     * @param  int|null  $available  pieces that are left; null when nobody sells it there
     */
    public function __construct(
        public string $packSizeId,
        public ?string $listingId,
        public int $quantity,
        public LineStatus $status,
        public ?string $vendorId = null,
        public ?string $locationId = null,
        public ?string $storeId = null,
        public ?int $pricePaise = null,
        public ?int $mrpPaise = null,
        public ?int $available = null,
    ) {}

    /** What it adds to the item total. 0 when it is not on the bill. */
    public function totalPaise(): int
    {
        return $this->status->isOnBill() ? (int) $this->pricePaise * $this->quantity : 0;
    }

    /** The same at MRP. Loose items have none, so their price counts. */
    public function mrpTotalPaise(): int
    {
        return $this->status->isOnBill() ? max((int) $this->mrpPaise, (int) $this->pricePaise) * $this->quantity : 0;
    }
}
