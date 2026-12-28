<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Domain\Enums\CountStatus;
use App\Modules\Inventory\Domain\Models\StockCount;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/inventory/counts/{stock_count}/reject. The stock stays as it is. */
final class RejectCount
{
    public function __construct(
        private readonly LockCount $counts,
        private readonly MayDecideCount $may,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $countId, string $reason): StockCount
    {
        return DB::transaction(function () use ($countId, $reason): StockCount {
            $count = $this->counts->toReview($countId);
            $this->may->check($count);
            $count->lines()->update(['open' => false]);
            $count->update([
                'status' => CountStatus::Rejected, 'decided_by_id' => $this->staff->id(), 'decided_by_name' => $this->staff->name(), 'decided_at' => now(), 'decision_note' => $reason,
            ]);
            $this->audit->record('inventory', 'count.rejected', 'stock_count', $count->id,
                ['status' => CountStatus::ToReview->value], ['status' => CountStatus::Rejected->value, 'number' => $count->displayNumber()], $reason, cityId: $count->city_id, storeId: $count->store_id);

            return $count;
        });
    }
}
