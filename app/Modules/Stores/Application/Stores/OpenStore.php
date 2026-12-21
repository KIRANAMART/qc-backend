<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Modules\Stores\Domain\Models\DarkStore;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/stores/{id}/open: needs a service area and timings, no reason. */
final class OpenStore
{
    public function __construct(
        private readonly FindsStoreSetup $setup,
        private readonly ChangeStoreStatus $change,
    ) {}

    public function __invoke(DarkStore $store): DarkStore
    {
        return DB::transaction(function () use ($store): DarkStore {
            $store = DarkStore::query()->lockForUpdate()->findOrFail($store->id);

            if ($store->status === StoreStatus::Open) {
                throw StoreException::alreadyIn(StoreStatus::Open, $store->latestStatusChange?->changed_by_name);
            }

            $setup = $this->setup->forStores([$store->id])[$store->id] ?? new StoreSetup;

            if (! $setup->complete()) {
                throw StoreException::setupMissing($setup);
            }

            return ($this->change)($store, StoreStatus::Open);
        });
    }
}
