<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Costs;

/** One pack size of a goods receipt. */
final readonly class BoughtGoods
{
    /**
     * @param  int  $costPaise  of a piece, with GST
     * @param  int|null  $lowestMrpPaise  the lowest MRP printed on these packs
     */
    public function __construct(
        public string $packSizeId,
        public int $costPaise,
        public ?int $lowestMrpPaise,
    ) {}
}
