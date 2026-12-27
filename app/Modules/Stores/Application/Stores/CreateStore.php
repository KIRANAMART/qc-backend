<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Stores\Contracts\Stores\FollowsNewStores;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use Illuminate\Container\Attributes\Tag;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/stores: a new store gets the next code of its city and starts in Setup. */
final class CreateStore
{
    /** @param  iterable<FollowsNewStores>  $followers */
    public function __construct(
        private readonly StoreRules $rules,
        private readonly StoreAudit $audit,
        private readonly CurrentStaffMember $staff,
        #[Tag(FollowsNewStores::class)]
        private readonly iterable $followers,
    ) {}

    public function __invoke(string $cityId, StoreData $data): DarkStore
    {
        return DB::transaction(function () use ($cityId, $data): DarkStore {
            // Row lock: one new store per city at a time, and the city code can't change meanwhile (UpdateCity).
            $city = City::query()->lockForUpdate()->findOrFail($cityId);
            $this->rules->check($city, $data);

            $store = new DarkStore($data->toArray());
            // Stores are never deleted, so the highest number + 1 was never used before.
            $store->number = 1 + (int) DarkStore::query()->where('city_id', $city->id)->max('number');
            $store->code = sprintf('%s-%02d', $city->code, $store->number);
            $store->city_id = $city->id;
            $store->status = StoreStatus::Setup;
            $store->created_by_id = $this->staff->id();
            $store->created_by_name = $this->staff->name();
            $store->save();

            $this->audit->record('store.created', $store);
            foreach ($this->followers as $follower) {
                $follower->storeAdded($store->id);
            }

            return $store;
        });
    }
}
