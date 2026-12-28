<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Stock\ClearShopsOf;
use App\Modules\Inventory\Application\Stock\StockEventLine;
use App\Modules\Inventory\Contracts\Events\StockChanged;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Support\Outbox\RecordOutboxEvent;

/** Marks a product as sold out, or sells it again. The number and the ledger stay; who did it is in the audit log. */
final class SwitchSoldOut
{
    public function __construct(
        private readonly RecordOutboxEvent $outbox,
        private readonly ClearShopsOf $clearShops,
        private readonly RecordAudit $audit,
    ) {}

    /** Inside a transaction, with the item locked. */
    public function __invoke(StockItem $item, bool $soldOut, VendorActor $by): void
    {
        if (($item->sold_out_at !== null) === $soldOut) {
            return;
        }
        $before = $item->available();
        $item->fill($soldOut ? ['sold_out_at' => now(), 'sold_out_by_id' => $by->id, 'sold_out_by_name' => $by->name] : ['sold_out_at' => null, 'sold_out_by_id' => null, 'sold_out_by_name' => null])->save();
        $this->audit->record('inventory', $soldOut ? 'vendor_stock.marked_sold_out' : 'vendor_stock.sold_again', 'stock_item', $item->id,
            ['sold_out' => ! $soldOut], ['sold_out' => $soldOut, 'on_hand' => $item->on_hand, 'vendor_id' => $item->vendor_id, 'changed_by_vendor_user' => $by->name], cityId: $item->city_id);
        if ($before !== $item->available()) {
            $this->outbox->handle(new StockChanged([StockEventLine::of($item, $before)]));
            ($this->clearShops)([$item]);
        }
    }
}
