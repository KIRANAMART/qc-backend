<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;

final readonly class PackSizePrices
{
    /**
     * @param  array{thumb: string, card: string, full: string}|null  $picture
     * @param  list<StorePriceView>  $stores
     */
    public function __construct(
        public PackSize $packSize,
        public ?array $picture,
        public array $stores,
    ) {}
}
