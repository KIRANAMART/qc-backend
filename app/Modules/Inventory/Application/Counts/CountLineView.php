<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Inventory\Domain\Models\StockCountLine;
use App\Modules\Inventory\Domain\Models\StockItem;

final readonly class CountLineView
{
    /**
     * @param  PackSize|null  $packSize  null = removed from the catalog
     * @param  array{thumb: string, card: string, full: string}|null  $picture
     * @param  StockItem|null  $item  only while the count waits for the review
     */
    public function __construct(
        public StockCountLine $line,
        public ?PackSize $packSize,
        public ?array $picture,
        public bool $showsDifference,
        public ?StockItem $item,
    ) {}

    public function isBlocked(): bool
    {
        return $this->item !== null && $this->line->isBlockedBy($this->item);
    }
}
