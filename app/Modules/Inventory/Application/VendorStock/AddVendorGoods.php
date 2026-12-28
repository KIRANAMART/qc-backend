<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Inventory\Application\Stock\MovementSource;
use App\Modules\Inventory\Domain\Enums\MovementType;
use App\Modules\Inventory\Domain\Models\VendorGoods;
use Illuminate\Support\Facades\DB;

/** POST /vendor/v1/inventory/stock/{listing}/add: new goods on top of what is there at this moment. The same key adds only once. */
final class AddVendorGoods
{
    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly LockVendorListings $lock,
        private readonly WriteVendorStock $write,
    ) {}

    public function __invoke(string $listingId, int $pieces, bool $sellAgain, string $key): VendorGoods
    {
        [$shop, $by] = [$this->vendor->shopThatCounts(), $this->vendor->actor()];

        return DB::transaction(function () use ($shop, $by, $listingId, $pieces, $sellAgain, $key): VendorGoods {
            $item = $this->lock->one($shop, $listingId)->item;
            $sent = VendorGoods::query()->where('vendor_id', $shop->id)->where('idempotency_key', $key)->first();
            if ($sent !== null) {
                return $sent->listing_id === $listingId && $sent->pieces === $pieces ? $sent : throw VendorStockException::keyReused();
            }
            $most = (int) config('inventory.vendor_stock.max_pieces');
            if ($item->on_hand + $pieces > $most) {
                throw VendorStockException::tooMany($most);
            }
            $goods = VendorGoods::query()->create([
                'stock_item_id' => $item->id, 'vendor_id' => $shop->id, 'listing_id' => $listingId, 'pieces' => $pieces, 'sold_again' => $sellAgain && $item->sold_out_at !== null,
                'idempotency_key' => $key, 'created_by_id' => $by->id, 'created_by_name' => $by->name,
            ]);
            ($this->write)([new VendorStockWrite($item, $item->on_hand + $pieces, $goods->sold_again ? false : null)], $by,
                new MovementSource(MovementType::Receive, VendorGoods::REF, $goods->id, 'New goods', $by->id, $by->name));

            return $goods;
        });
    }
}
