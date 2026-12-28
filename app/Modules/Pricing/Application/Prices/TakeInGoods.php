<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Application\Shared\PriceTransaction;
use App\Modules\Pricing\Contracts\Costs\BoughtGoods;
use App\Modules\Pricing\Contracts\Costs\TakesInGoods;
use App\Modules\Pricing\Domain\DecidePrice;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Pricing\Domain\PriceDecision;
use App\Modules\Pricing\Domain\RuleBook;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

final class TakeInGoods implements TakesInGoods
{
    public function __construct(
        private readonly FindsPackSizes $packSizes,
        private readonly LoadStorePrices $prices,
        private readonly WriteStorePrices $write,
        private readonly PriceTransaction $transaction,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(DarkStoreSummary $store, array $goods, string $reference): void
    {
        $this->transaction->run(function () use ($store, $goods, $reference): void {
            $ids = array_map(fn (BoughtGoods $one): string => $one->packSizeId, $goods);
            $packSizes = $this->packSizes->byIds($ids);
            $rows = ($this->prices)([$store->id], $ids)[$store->id] ?? [];
            $rules = new RuleBook(PriceRule::query()->where('active', true)->get());
            $writes = [];
            foreach ($goods as $one) {
                $packSize = $packSizes[$one->packSizeId] ?? null;
                if ($packSize === null) {
                    continue;
                }
                $row = $rows[$one->packSizeId] ?? null;
                if ($one->costPaise !== $row?->cost_paise) {
                    $this->audit->record('pricing', 'price.cost_changed', 'pack_size', $packSize->id,
                        ['cost_paise' => $row?->cost_paise], ['cost_paise' => $one->costPaise], $reference, cityId: $store->cityId, storeId: $store->id);
                }
                $writes[] = new StorePriceWrite($store, $packSize, $row, $this->decide($packSize, $store, $row, $one, $rules), $one->costPaise);
            }
            ($this->write)($writes, new Author(PriceSource::Rule, $this->staff->id(), $this->staff->name(), $reference));
        });
    }

    private function decide(PackSize $packSize, DarkStoreSummary $store, ?StorePrice $row, BoughtGoods $goods, RuleBook $rules): PriceDecision
    {
        // A markup rule moves the price with the new cost.
        $now = ($row === null ? new StorePrice : clone $row)->fill(['cost_paise' => $goods->costPaise]);
        $decision = DecidePrice::now($packSize, $store, $now, $rules);
        if ($goods->lowestMrpPaise === null || $decision->pricePaise === null || $goods->lowestMrpPaise >= ($decision->oldMrpPaise ?? $packSize->mrpPaise)) {
            return $decision;
        }

        // The same as packs that are left over when the MRP goes up in the catalog: the lower MRP counts until "only new packs left".
        return DecidePrice::now($packSize, $store, $now->fill([
            'price_paise' => $decision->pricePaise, 'origin' => $decision->origin, 'mrp_paise' => $goods->lowestMrpPaise, 'old_mrp_paise' => $goods->lowestMrpPaise,
        ]), $rules);
    }
}
