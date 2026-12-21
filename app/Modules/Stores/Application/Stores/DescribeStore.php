<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Stores\Domain\Enums\CityStatus;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Modules\Stores\Domain\Models\DarkStore;

/** Adds setup, last open / close changes and the "last open store" warning to one store. */
final class DescribeStore
{
    private const RECENT_CHANGES = 3;

    public function __construct(
        private readonly FindsStoreSetup $setup,
        private readonly CurrentStaffMember $staff,
    ) {}

    public function __invoke(DarkStore $store): StoreDetail
    {
        return new StoreDetail(
            store: $store,
            setup: $this->setup->forStores([$store->id])[$store->id] ?? new StoreSetup,
            recentChanges: array_values($store->statusChanges()->limit(self::RECENT_CHANGES)->get()->all()),
            lastOpenInLiveCity: $this->isLastOpenInLiveCity($store),
            // People who run the store see the full phone and email, view-only roles a masked one.
            showContact: $this->staff->can('stores.list.edit') || $this->staff->can('stores.timings.edit'),
        );
    }

    private function isLastOpenInLiveCity(DarkStore $store): bool
    {
        return $store->status === StoreStatus::Open
            && $store->city->status === CityStatus::Live
            && DarkStore::query()
                ->where('city_id', $store->city_id)
                ->where('status', StoreStatus::Open)
                ->whereKeyNot($store->id)
                ->doesntExist();
    }
}
