<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

/** The filters of a list with their choices. An empty list or null = don't show this filter. */
final readonly class FilterMenu
{
    /**
     * @param  int|null  $offer  products on offer
     * @param  int|null  $ourStore  products delivered from our store; null when all or none are
     * @param  list<FilterChoice>  $foodTypes
     * @param  list<FilterChoice>  $brands  most products first
     * @param  list<FilterChoice>  $prices  cheap to expensive
     * @param  list<FilterChoice>  $countries  India first, then A to Z
     */
    public function __construct(
        public ?int $offer,
        public ?int $ourStore,
        public array $foodTypes,
        public array $brands,
        public array $prices,
        public array $countries,
    ) {}
}
