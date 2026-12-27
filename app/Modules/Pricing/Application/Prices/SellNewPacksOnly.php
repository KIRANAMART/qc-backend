<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Application\Shared\PriceTransaction;
use App\Modules\Pricing\Application\Shared\StoresInScope;
use App\Modules\Pricing\Domain\DecidePrice;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Domain\RuleBook;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** POST /admin/v1/pricing/prices/{pack_size}/new-packs-only: no pack with the old, lower MRP is left, so the rule may use the new one. */
final class SellNewPacksOnly
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly FindsPackSizes $packSizes,
        private readonly LoadStorePrices $prices,
        private readonly WriteStorePrices $write,
        private readonly PriceTransaction $transaction,
        private readonly CurrentStaffMember $staff,
    ) {}

    /** @param  list<string>  $storeIds */
    public function __invoke(string $packSizeId, array $storeIds): void
    {
        $stores = $this->stores->some($storeIds);
        $this->transaction->run(function () use ($packSizeId, $stores): void {
            $packSize = $this->packSizes->byIds([$packSizeId])[$packSizeId] ?? throw new ModelNotFoundException;
            $rules = new RuleBook(PriceRule::query()->where('active', true)->get());
            $writes = [];
            foreach (($this->prices)(array_map(strval(...), array_keys($stores)), [$packSizeId]) as $storeId => $rows) {
                $row = $rows[$packSizeId];
                if ($row->old_mrp_paise !== null) {
                    $withoutOld = (clone $row)->fill(['old_mrp_paise' => null, 'mrp_paise' => $packSize->mrpPaise]);
                    $writes[] = new StorePriceWrite($stores[$storeId], $packSize, $row, DecidePrice::now($packSize, $stores[$storeId], $withoutOld, $rules), $row->cost_paise);
                }
            }
            ($this->write)($writes, new Author(PriceSource::Mrp, $this->staff->id(), $this->staff->name(), 'Only new packs left'));
        });
    }
}
