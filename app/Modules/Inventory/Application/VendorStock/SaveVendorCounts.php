<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Inventory\Application\Stock\MovementSource;
use App\Modules\Inventory\Domain\Enums\MovementType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** POST /vendor/v1/inventory/stock: what is on the shelf now, many in one go. A wrong one does not hold up the others. */
final class SaveVendorCounts
{
    /** In stock_movements.ref_type. */
    public const REF = 'vendor_count';

    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly LockVendorListings $lock,
        private readonly CheckVendorCount $check,
        private readonly WriteVendorStock $write,
    ) {}

    /** @param  list<VendorCount>  $counts */
    public function __invoke(array $counts, bool $confirmUnusual): ChangedVendorStock
    {
        [$shop, $by] = [$this->vendor->shopThatCounts(), $this->vendor->actor()];

        return DB::transaction(function () use ($shop, $by, $counts, $confirmUnusual): ChangedVendorStock {
            $listings = ($this->lock)($shop, array_map(fn (VendorCount $count): string => $count->listingId, $counts));
            $result = new ChangedVendorStock;
            $writes = [];
            foreach ($counts as $count) {
                try {
                    $locked = $listings[$count->listingId] ?? throw VendorStockException::listingNotFound();
                    ($this->check)($locked, $count, $confirmUnusual);
                } catch (VendorStockException $e) {
                    $result->failed($count->listingId, $e);

                    continue;
                }
                $writes[] = new VendorStockWrite($locked->item, $count->onHand);
                $result->done[] = $count->listingId;
            }
            ($this->write)($writes, $by, new MovementSource(MovementType::Adjust, self::REF, strtolower((string) Str::ulid()), 'By hand', $by->id, $by->name));

            return $result;
        });
    }
}
