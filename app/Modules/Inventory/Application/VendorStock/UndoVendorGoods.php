<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Inventory\Application\Stock\MovementSource;
use App\Modules\Inventory\Domain\Enums\MovementType;
use App\Modules\Inventory\Domain\Models\StockMovement;
use App\Modules\Inventory\Domain\Models\VendorGoods;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/** POST /vendor/v1/inventory/additions/{addition}/undo: takes new goods back with a second line in the ledger. Twice changes nothing. */
final class UndoVendorGoods
{
    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly LockVendorListings $lock,
        private readonly WriteVendorStock $write,
    ) {}

    public function __invoke(string $id): VendorGoods
    {
        [$shop, $by] = [$this->vendor->shopThatCounts(), $this->vendor->actor()];

        return DB::transaction(function () use ($shop, $by, $id): VendorGoods {
            $listingId = VendorGoods::query()->where('vendor_id', $shop->id)->whereKey($id)->value('listing_id') ?? throw new ModelNotFoundException;
            $item = $this->lock->one($shop, $listingId)->item;
            $goods = VendorGoods::query()->findOrFail($id);
            if ($goods->undone_at !== null) {
                return $goods;
            }
            // A number typed since says what is really there.
            $came = (int) StockMovement::query()->where('ref_type', VendorGoods::REF)->where('ref_id', $goods->id)->min('seq');
            $typed = StockMovement::query()->where('stock_item_id', $goods->stock_item_id)->where('seq', '>', $came)->where('type', MovementType::Adjust)->where('ref_type', '<>', VendorGoods::REF)->exists();
            if ($typed || $goods->stock_item_id !== $item->id || $goods->created_at->lt(now()->subMinutes((int) config('inventory.vendor_stock.undo_minutes')))) {
                throw VendorStockException::undoTooLate();
            }
            if ($item->free() < $goods->pieces) {
                throw VendorStockException::goodsSold($item);
            }
            ($this->write)([new VendorStockWrite($item, $item->on_hand - $goods->pieces, $goods->sold_again ? true : null)], $by,
                new MovementSource(MovementType::Adjust, VendorGoods::REF, $goods->id, 'New goods', $by->id, $by->name));
            $goods->update(['undone_at' => now()]);

            return $goods;
        });
    }
}
