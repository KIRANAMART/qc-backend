<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Domain\Enums\ReceiptStatus;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use Illuminate\Support\Facades\DB;

/** POST .../goods-receipts/{goods_receipt}/throw-away: nothing comes in. The order can be counted again. */
final class ThrowAwayReceipt
{
    public function __construct(
        private readonly LockReceipt $receipts,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(string $id): GoodsReceipt
    {
        return DB::transaction(function () use ($id): GoodsReceipt {
            $receipt = $this->receipts->counting($id);
            $receipt->update(['status' => ReceiptStatus::ThrownAway, 'ended_at' => now(), 'ended_by_name' => $this->staff->name()]);
            $this->audit->record('inventory', 'receipt.thrown_away', 'goods_receipt', $receipt->id, ['status' => ReceiptStatus::Counting->value],
                ['status' => ReceiptStatus::ThrownAway->value, 'number' => $receipt->displayNumber()], cityId: $receipt->city_id, storeId: $receipt->store_id);

            return $receipt;
        });
    }
}
