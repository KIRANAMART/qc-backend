<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Domain\Enums\CountStatus;
use App\Modules\Inventory\Domain\Models\StockCount;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/inventory/counts/{stock_count}/cancel, only while it is counted. */
final class CancelCount
{
    public function __construct(
        private readonly LockCount $counts,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $countId): StockCount
    {
        return DB::transaction(function () use ($countId): StockCount {
            $count = $this->counts->counting($countId);
            $count->lines()->update(['open' => false]);
            $count->update(['status' => CountStatus::Cancelled, 'decided_by_id' => $this->staff->id(), 'decided_by_name' => $this->staff->name(), 'decided_at' => now()]);
            $this->audit->record('inventory', 'count.cancelled', 'stock_count', $count->id,
                ['status' => CountStatus::Counting->value], ['status' => CountStatus::Cancelled->value, 'number' => $count->displayNumber()], cityId: $count->city_id, storeId: $count->store_id);

            return $count;
        });
    }
}
