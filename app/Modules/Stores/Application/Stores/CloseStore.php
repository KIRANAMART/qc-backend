<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Stores\Domain\Enums\StoreCloseReason;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Modules\Stores\Domain\Models\DarkStore;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/stores/{id}/close: stops new orders until someone opens it again by hand. */
final class CloseStore
{
    public function __construct(private readonly ChangeStoreStatus $change) {}

    public function __invoke(DarkStore $store, StoreCloseReason $reason, ?string $note): DarkStore
    {
        return DB::transaction(function () use ($store, $reason, $note): DarkStore {
            $store = DarkStore::query()->lockForUpdate()->findOrFail($store->id);

            return match ($store->status) {
                StoreStatus::Open => ($this->change)($store, StoreStatus::Closed, $reason, $note),
                StoreStatus::Closed => throw StoreException::alreadyIn(StoreStatus::Closed, $store->latestStatusChange?->changed_by_name),
                StoreStatus::Setup => throw StoreException::neverOpened(),
            };
        });
    }
}
