<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Quotes;

final readonly class QuoteChange
{
    /**
     * @param  string|null  $packSizeId  only for an item
     * @param  string|null  $listingId  only for an item of a vendor
     * @param  int  $beforePaise  an item: the price of one piece
     */
    public function __construct(
        public ChangeKind $kind,
        public ?string $packSizeId,
        public ?string $listingId,
        public int $beforePaise,
        public int $nowPaise,
    ) {}

    public function differencePaise(): int
    {
        return $this->nowPaise - $this->beforePaise;
    }
}
