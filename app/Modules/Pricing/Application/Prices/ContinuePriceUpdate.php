<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Pricing\Application\Shared\Author;
use App\Modules\Pricing\Application\Shared\PriceTransaction;
use App\Modules\Pricing\Application\VendorPrices\SyncVendorPrices;
use App\Modules\Pricing\Domain\Enums\PriceSource;
use App\Modules\Pricing\Domain\Models\PriceUpdate;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;

/** The next parts of a price update. Each part is saved with its place in the list, so a lost worker costs nothing. */
final class ContinuePriceUpdate
{
    public function __construct(
        private readonly PriceTransaction $transaction,
        private readonly FindsDarkStores $stores,
        private readonly RecalculatePrices $recalculate,
        private readonly SyncVendorPrices $vendors,
    ) {}

    /** @return bool is it finished? */
    public function __invoke(string $id): bool
    {
        $until = microtime(true) + (int) config('pricing.work_seconds');
        do {
            $finished = $this->transaction->run(fn (): bool => $this->part($id));
        } while (! $finished && microtime(true) < $until);

        return $finished;
    }

    private function part(string $id): bool
    {
        $update = PriceUpdate::query()->whereNull('finished_at')->lockForUpdate()->find($id);
        if ($update === null) {
            return true;
        }
        $stores = array_intersect_key($this->stores->all(), array_flip($update->store_ids));
        $size = max(1, intdiv((int) config('pricing.prices_at_once'), max(1, count($stores))));
        $some = array_slice($update->pack_size_ids, $update->position, $size);
        $changed = $some === [] ? 0 : ($this->recalculate)($stores, $some, new Author(PriceSource::Rule, $update->actor_id, $update->actor_name));
        if ($update->rule_id === null && $some !== []) {
            $this->vendors->packSizes($some, new Author(PriceSource::Mrp, $update->actor_id, $update->actor_name));
        }
        $position = $update->position + count($some);
        $finished = $position >= count($update->pack_size_ids);
        $update->update(['position' => $position, 'changed' => $update->changed + $changed, 'finished_at' => $finished ? now() : null]);

        return $finished;
    }
}
