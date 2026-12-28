<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\GoodsReceiptLine;
use Illuminate\Support\Facades\DB;

/** PUT .../goods-receipts/{goods_receipt}/lines/{receipt_line}: each product is saved by itself, and again when it is counted again. */
final class CountGoods
{
    public function __construct(
        private readonly LockReceipt $receipts,
        private readonly CheckGoodsCount $check,
        private readonly CurrentStaffMember $staff,
    ) {}

    public function __invoke(GoodsReceipt $receipt, string $lineId, GoodsCount $count): GoodsReceiptLine
    {
        return DB::transaction(function () use ($receipt, $lineId, $count): GoodsReceiptLine {
            $line = $this->receipts->counting($receipt->id)->lines()->with('orderLine')->findOrFail($lineId);
            $counted = $count->came !== null;
            $line->update([
                'came' => $count->came, 'refused' => $count->refused, 'refuse_reason' => $count->refuseReason, 'batches' => ($this->check)($line, $count),
                'counted_by_name' => $counted ? $this->staff->name() : null, 'counted_at' => $counted ? now() : null,
            ]);

            return $line;
        });
    }
}
