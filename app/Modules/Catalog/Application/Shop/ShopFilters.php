<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

/** What a customer picked. Within one filter any choice fits; all filters together must fit. */
final readonly class ShopFilters
{
    /** Percent off that counts as an offer. Smaller ones get no badge either. */
    public const MIN_OFFER_PERCENT = 5;

    /**
     * @param  list<string>  $foodTypes  codes
     * @param  list<string>  $brandIds
     * @param  list<PriceStep>  $prices
     * @param  list<string>  $countries  codes
     * @param  list<string>|null  $categoryIds  null = all; an empty list fits nothing
     */
    public function __construct(
        public bool $offer = false,
        public bool $ourStore = false,
        public array $foodTypes = [],
        public array $brandIds = [],
        public array $prices = [],
        public array $countries = [],
        public ?array $categoryIds = null,
    ) {}

    /** @param  list<string>|null  $categoryIds */
    public function inCategories(?array $categoryIds): self
    {
        return new self($this->offer, $this->ourStore, $this->foodTypes, $this->brandIds, $this->prices, $this->countries, $categoryIds);
    }

    public function areEmpty(): bool
    {
        return $this == new self;
    }

    /**
     * The products that fit. $without leaves out one filter, to count what its other choices would give.
     *
     * @param  list<RangeItem>  $items
     * @return list<RangeItem>
     */
    public function apply(array $items, ?ShopFilter $without = null): array
    {
        return array_values(array_filter($items,
            fn (RangeItem $item): bool => array_all(ShopFilter::cases(), fn (ShopFilter $filter): bool => $filter === $without || $this->fits($item, $filter))));
    }

    private function fits(RangeItem $item, ShopFilter $filter): bool
    {
        return match ($filter) {
            ShopFilter::Offer => ! $this->offer || $item->offPercent >= self::MIN_OFFER_PERCENT,
            ShopFilter::OurStore => ! $this->ourStore || $item->fromOurStore,
            ShopFilter::FoodType => $this->foodTypes === [] || in_array($item->foodType, $this->foodTypes, true),
            ShopFilter::Brand => $this->brandIds === [] || in_array($item->brandId, $this->brandIds, true),
            ShopFilter::Price => $this->prices === [] || array_any($this->prices, fn (PriceStep $step): bool => $step->has($item->pricePaise)),
            ShopFilter::Country => $this->countries === [] || in_array($item->country, $this->countries, true),
            ShopFilter::Category => $this->categoryIds === null || in_array($item->categoryId, $this->categoryIds, true),
        };
    }
}
