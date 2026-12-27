<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Application\Shared\PriceTransaction;
use App\Modules\Pricing\Application\Shared\PricingException;
use App\Modules\Pricing\Application\Shared\StoresInScope;
use App\Modules\Pricing\Domain\Enums\PriceOrigin;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Domain\PriceDecision;
use App\Modules\Pricing\Domain\PriceMath;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** POST /admin/v1/pricing/prices/copy: the prices of one store, set by hand in other stores. */
final class CopyPrices
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly FindsPackSizes $packSizes,
        private readonly LoadStorePrices $prices,
        private readonly CheckTypedPrice $check,
        private readonly WriteStorePrices $write,
        private readonly PriceTransaction $transaction,
        private readonly CurrentStaffMember $staff,
    ) {}

    /**
     * @param  list<string>  $packSizeIds
     * @param  list<string>  $toStoreIds
     */
    public function __invoke(string $fromStoreId, array $packSizeIds, array $toStoreIds, bool $confirmUnusual): ChangedPrices
    {
        $from = $this->stores->one($fromStoreId);
        $to = array_diff_key($this->stores->some($toStoreIds), [$from->id => true]);

        return $this->transaction->run(function () use ($from, $to, $packSizeIds, $confirmUnusual): ChangedPrices {
            $packSizes = $this->packSizes->byIds($packSizeIds);
            $rows = ($this->prices)([$from->id, ...array_map(strval(...), array_keys($to))], $packSizeIds);
            $result = new ChangedPrices;
            $writes = [];
            foreach ($packSizeIds as $id) {
                $packSize = $packSizes[$id] ?? throw new ModelNotFoundException;
                foreach ($to as $store) {
                    $row = $rows[$store->id][$id] ?? null;
                    try {
                        $price = ($rows[$from->id][$id] ?? null)->price_paise ?? throw PricingException::withoutPrice();
                        $oldMrp = ($this->check)($packSize, $row, $price);
                        if (! $confirmUnusual && PriceMath::isUnusual($row?->price_paise, $price)) {
                            throw PricingException::needsConfirmation($price, [$packSize->label()]);
                        }
                    } catch (PricingException $e) {
                        $result->failed($id, $store->id, $e);

                        continue;
                    }
                    $writes[] = new StorePriceWrite($store, $packSize, $row, new PriceDecision($price, PriceOrigin::Hand, null, $oldMrp), $row?->cost_paise);
                    $result->done($id, $store->id);
                }
            }
            ($this->write)($writes, new Author(PriceSource::Hand, $this->staff->id(), $this->staff->name(), "Copied from {$from->label()}"));

            return $result;
        });
    }
}
