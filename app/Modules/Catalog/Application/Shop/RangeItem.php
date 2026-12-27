<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Contracts\Listings\Offer;

/** A product that is sold at a place, with what filters and orders need. Price and the rest are of the size on its card. */
final readonly class RangeItem
{
    /** @param  string|null  $foodType  code of the answer: veg, non_veg */
    public function __construct(
        public string $productId,
        public int $number,
        public string $categoryId,
        public ?string $brandId,
        public ?string $foodType,
        /** Code of the answer: in, be. */
        public ?string $country,
        public int $pricePaise,
        public int $offPercent,
        public bool $inStock,
        public bool $canSellNow,
        public bool $fromOurStore,
        public int $deliveryMinutes,
    ) {}

    /** @param  object{product_id: string, number: int, category_id: string, brand_id: string|null, food_type: string|null, country: string|null, sold_as: string, mrp_paise: int|null}  $row */
    public static function of(object $row, Offer $offer): self
    {
        return new self(
            $row->product_id, $row->number, $row->category_id, $row->brand_id, $row->food_type, $row->country,
            $offer->pricePaise,
            Discount::percent($offer->pricePaise, $row->sold_as === 'loose' ? null : $row->mrp_paise),
            $offer->inStock(), $offer->canSellNow(), $offer->fromOurStore(), $offer->deliveryMinutes ?? 0,
        );
    }

    /** The same product with another size on its card. */
    public function withOffer(Offer $offer, int $offPercent): self
    {
        return new self($this->productId, $this->number, $this->categoryId, $this->brandId, $this->foodType, $this->country,
            $offer->pricePaise, $offPercent, $offer->inStock(), $offer->canSellNow(), $offer->fromOurStore(), $offer->deliveryMinutes ?? 0);
    }

    /** @return list<string|int|bool|null> for the cache */
    public function toArray(): array
    {
        return array_values(get_object_vars($this));
    }
}
