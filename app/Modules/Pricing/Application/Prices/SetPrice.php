<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Application\Shared\PriceTransaction;
use App\Modules\Pricing\Application\Shared\PricingException;
use App\Modules\Pricing\Application\Shared\StoresInScope;
use App\Modules\Pricing\Domain\DecidePrice;
use App\Modules\Pricing\Domain\Enums\PriceOrigin;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Pricing\Domain\PriceDecision;
use App\Modules\Pricing\Domain\PriceMath;
use App\Modules\Pricing\Domain\RuleBook;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** PUT /admin/v1/pricing/prices/{pack_size}: a price by hand or the buying cost, in one store or several. All or nothing. */
final class SetPrice
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly FindsPackSizes $packSizes,
        private readonly LoadStorePrices $prices,
        private readonly CheckTypedPrice $check,
        private readonly WriteStorePrices $write,
        private readonly PriceTransaction $transaction,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $packSizeId, TypedPrice $typed): void
    {
        $stores = $this->stores->some(array_values(array_unique([$typed->storeId, ...$typed->alsoStoreIds])));

        $this->transaction->run(function () use ($packSizeId, $typed, $stores): void {
            $packSize = $this->packSizes->byIds([$packSizeId])[$packSizeId] ?? throw new ModelNotFoundException;
            $rows = array_map(fn (array $row): StorePrice => $row[$packSizeId], ($this->prices)(array_map(strval(...), array_keys($stores)), [$packSizeId]));
            $open = $rows[$typed->storeId] ?? null;
            if (($open->version ?? 0) !== $typed->version) {
                throw PricingException::changedByOthers($open?->updated_by_name, $open?->price_paise);
            }

            $rules = new RuleBook(PriceRule::query()->where('active', true)->get());
            $writes = $unusual = [];
            foreach ($stores as $storeId => $store) {
                $row = $rows[$storeId] ?? null;
                $cost = $typed->hasCost ? $typed->costPaise : $row?->cost_paise;
                if ($typed->pricePaise === null) {
                    // A markup rule moves the price with the new cost.
                    $decision = DecidePrice::now($packSize, $store, ($row === null ? new StorePrice : clone $row)->fill(['cost_paise' => $cost]), $rules);
                } else {
                    $decision = new PriceDecision($typed->pricePaise, PriceOrigin::Hand, null, ($this->check)($packSize, $row, $typed->pricePaise));
                    if (PriceMath::isUnusual($row?->price_paise, $typed->pricePaise)) {
                        $unusual[] = $store->label();
                    }
                }
                if ($cost !== $row?->cost_paise) {
                    $this->audit->record('pricing', 'price.cost_changed', 'pack_size', $packSize->id,
                        ['cost_paise' => $row?->cost_paise], ['cost_paise' => $cost], $typed->note, cityId: $store->cityId, storeId: $store->id);
                }
                $writes[] = new StorePriceWrite($store, $packSize, $row, $decision, $cost);
            }
            if ($unusual !== [] && ! $typed->confirmUnusual) {
                throw PricingException::needsConfirmation((int) $typed->pricePaise, $unusual);
            }
            ($this->write)($writes, new Author($typed->pricePaise === null ? PriceSource::Rule : PriceSource::Hand, $this->staff->id(), $this->staff->name(), $typed->note));
        });
    }
}
