<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Application\Shared\PriceTransaction;
use App\Modules\Pricing\Application\Shared\PricingException;
use App\Modules\Pricing\Application\Shared\StoresInScope;
use App\Modules\Pricing\Domain\DecidePrice;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Domain\RuleBook;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** POST /admin/v1/pricing/prices/back-to-rule: forget prices set by hand. */
final class BackToRule
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly FindsPackSizes $packSizes,
        private readonly LoadStorePrices $prices,
        private readonly WriteStorePrices $write,
        private readonly PriceTransaction $transaction,
        private readonly CurrentStaffMember $staff,
    ) {}

    /** @param  list<string>  $packSizeIds */
    public function __invoke(string $storeId, array $packSizeIds): ChangedPrices
    {
        $store = $this->stores->one($storeId);

        return $this->transaction->run(function () use ($store, $packSizeIds): ChangedPrices {
            $rules = new RuleBook(PriceRule::query()->where('active', true)->get());
            $rows = ($this->prices)([$store->id], $packSizeIds)[$store->id] ?? [];
            $packSizes = $this->packSizes->byIds($packSizeIds);
            $result = new ChangedPrices;
            $writes = [];
            foreach ($packSizeIds as $id) {
                $packSize = $packSizes[$id] ?? throw new ModelNotFoundException;
                $row = $rows[$id] ?? null;
                $decision = $packSize->mrpPaise === null ? null : DecidePrice::byRule($packSize, $store, $row?->cost_paise, DecidePrice::oldMrp($row, $packSize->mrpPaise), $rules);
                if ($decision === null) {
                    $result->failed($id, $store->id, PricingException::withoutRule());

                    continue;
                }
                $writes[] = new StorePriceWrite($store, $packSize, $row, $decision, $row?->cost_paise);
                $result->done($id, $store->id);
            }
            ($this->write)($writes, new Author(PriceSource::Rule, $this->staff->id(), $this->staff->name()));

            return $result;
        });
    }
}
