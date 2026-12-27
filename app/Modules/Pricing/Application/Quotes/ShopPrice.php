<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Quotes;

use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Pricing\Domain\PriceMath;
use App\Modules\Pricing\Domain\Quotes\PriorPrice;

/** The price of one seller, as customers see it. */
final readonly class ShopPrice
{
    public function __construct(
        public Offer $offer,
        public ?int $mrpPaise,
        private ?PriorPrice $prior,
    ) {}

    /** The lowest price belongs to a struck MRP. Without one there is nothing to compare. */
    public function lowest(): ?PriorPrice
    {
        return $this->isBelowMrp() ? $this->prior : null;
    }

    /** Null when "% off" would be 0 or would mislead: first price here, or it was cheaper in the 30 days before. */
    public function offPercent(): ?int
    {
        if (! $this->isBelowMrp() || $this->prior?->allowsOff($this->offer->pricePaise) !== true) {
            return null;
        }

        return PriceMath::percentOff($this->offer->pricePaise, (int) $this->mrpPaise) ?: null;
    }

    private function isBelowMrp(): bool
    {
        return $this->mrpPaise !== null && $this->offer->pricePaise < $this->mrpPaise;
    }
}
