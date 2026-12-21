<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Stores\Contracts\Events\StoreStatusChanged;
use App\Modules\Stores\Domain\Enums\StoreCloseReason;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\StoreStatusChange;
use App\Support\Outbox\RecordOutboxEvent;

/**
 * The part open and close share: new status, history row, audit entry and outbox event, all in the
 * caller's transaction with the store row locked. The version stays: an open edit form is not outdated.
 */
final class ChangeStoreStatus
{
    public function __construct(
        private readonly CurrentStaffMember $staff,
        private readonly StoreAudit $audit,
        private readonly RecordOutboxEvent $event,
    ) {}

    public function __invoke(DarkStore $store, StoreStatus $to, ?StoreCloseReason $reason = null, ?string $note = null): DarkStore
    {
        $from = $store->status;
        $before = StoreAudit::snapshot($store);
        $now = now();

        $store->status = $to;
        $store->save();

        StoreStatusChange::query()->create([
            'store_id' => $store->id,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'note' => $note,
            'changed_by_id' => $this->staff->id(),
            'changed_by_name' => $this->staff->name(),
            'changed_at' => $now,
        ]);

        $this->audit->record($to === StoreStatus::Open ? 'store.opened' : 'store.closed', $store, $before,
            $reason === null ? null : $reason->label().($note === null ? '' : ": {$note}"));

        $this->event->handle(new StoreStatusChanged(
            storeId: $store->id,
            cityId: $store->city_id,
            code: $store->code,
            from: $from->value,
            to: $to->value,
            reason: $reason?->value,
            changedAt: $now->toIso8601String(),
        ));

        return $store->unsetRelations();
    }
}
