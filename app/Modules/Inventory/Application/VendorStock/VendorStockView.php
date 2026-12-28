<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;

/** A product of a vendor for the screen. */
final readonly class VendorStockView
{
    /**
     * @param  array{thumb: string, card: string, full: string}|null  $picture
     * @param  list<array{id: string, name: string, on_hand: int, reserved: int, to_sell: int}>  $stores  empty at own locations
     */
    public function __construct(
        public ListingStock $stock,
        public PackSize $packSize,
        public ?array $picture,
        public array $stores,
    ) {}
}
