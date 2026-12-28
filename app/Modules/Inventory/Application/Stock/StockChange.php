<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Inventory\Domain\Models\StockItem;

/** What ChangeStock does with one stock item. */
final readonly class StockChange
{
    /**
     * @param  int  $onHand  pieces that come in, below 0 = go out
     * @param  int  $reserved  pieces that are reserved, below 0 = freed
     * @param  MovementSource|null  $source  needed when on hand changes; reserving is no movement, nothing left the store
     * @param  string|null  $batchId  null = out of the batches that end first, into the batch nobody knows more about
     * @param  int  $blocked  pieces of the batch that go off sale because it is too old, below 0 = back on sale; part of $reserved
     */
    private function __construct(
        public StockItem $item,
        public int $onHand,
        public int $reserved,
        public ?MovementSource $source,
        public ?string $batchId = null,
        public int $blocked = 0,
    ) {}

    public static function move(StockItem $item, int $pieces, MovementSource $source, int $freed = 0, ?string $batchId = null): self
    {
        return new self($item, $pieces, -$freed, $source, $batchId);
    }

    /** Still in the store, but not for sale any more. */
    public static function reserve(StockItem $item, int $pieces): self
    {
        return new self($item, 0, $pieces, null);
    }

    public static function free(StockItem $item, int $pieces): self
    {
        return new self($item, 0, -$pieces, null);
    }

    /** Past the last day to sell. Below 0 = the date was wrong, or an adjustment holds these pieces now. */
    public static function block(StockItem $item, string $batchId, int $pieces): self
    {
        return new self($item, 0, $pieces, null, $batchId, $pieces);
    }
}
