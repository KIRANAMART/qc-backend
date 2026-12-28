<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Adjustments;

use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;
use App\Modules\Inventory\Domain\Models\StockAdjustment;

/** GET /admin/v1/inventory/adjustments/{stock_adjustment} */
final class ShowAdjustment
{
    public function __construct(
        private readonly DescribeAdjustments $describe,
        private readonly LockAdjustment $adjustments,
    ) {}

    public function __invoke(StockAdjustment $adjustment): AdjustmentDetail
    {
        $days = (int) config('inventory.adjustments.pattern_days');
        $same = StockAdjustment::query()->toBase()->where('store_id', $adjustment->store_id)->where('reason', $adjustment->reason)
            ->where('status', AdjustmentStatus::Saved)->where('created_at', '>=', now()->subDays($days))->where('id', '<>', $adjustment->id)
            ->selectRaw('count(*) AS adjustments, coalesce(sum(abs(quantity)), 0) AS pieces, coalesce(sum(abs(quantity) * piece_value_paise), 0) AS value')->first();

        return new AdjustmentDetail($this->describe->many([$adjustment])[0], [
            'days' => $days, 'adjustments' => (int) $same?->adjustments, 'pieces' => (int) $same?->pieces, 'value_paise' => (int) $same?->value,
        ], $this->adjustments->isOwn($adjustment));
    }
}
