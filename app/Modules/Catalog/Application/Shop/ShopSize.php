<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Catalog\Domain\Enums\SoldAs;
use App\Modules\Catalog\Domain\Models\ProductVariant;

/** A pack size that is sold at a place. */
final readonly class ShopSize
{
    /**
     * @param  string|null  $detail  what else tells it apart, e.g. "Kesar"
     * @param  non-empty-list<Offer>  $offers  the default seller first, one per vendor
     */
    public function __construct(
        public ProductVariant $packSize,
        public SoldAs $soldAs,
        public ?string $detail,
        public array $offers,
    ) {}

    /** The seller a customer gets without choosing. Its price also shows while the size is sold out. */
    public function seller(): Offer
    {
        return $this->offers[0];
    }

    public function inStock(): bool
    {
        return $this->seller()->inStock();
    }

    /** Loose items have no MRP: what staff save there is only a limit for us. */
    public function mrpPaise(): ?int
    {
        return $this->soldAs === SoldAs::Loose ? null : $this->packSize->mrp_paise;
    }

    public function offPercent(Offer $offer): int
    {
        return Discount::percent($offer->pricePaise, $this->mrpPaise());
    }

    public function unitPrice(Offer $offer): ?UnitPrice
    {
        return UnitPrice::of($offer->pricePaise, $this->packSize->size, $this->packSize->unit);
    }
}
