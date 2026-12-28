<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Adjustments\AdjustmentView;
use App\Modules\Inventory\Domain\Enums\AdjustmentReason;
use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;
use App\Modules\Inventory\Domain\Enums\ValueBasis;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pieces that staff took out or added by hand.
 *
 * @property AdjustmentView $resource
 */
final class StockAdjustmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $adjustment = $this->resource->adjustment;

        return [
            'id' => $adjustment->id,
            /** @var string AD-000214 */
            'number' => $adjustment->displayNumber(),
            // As it is now.
            'stock_item' => new StockItemResource($this->resource->stock),
            // Null = pieces went out of the batches that end first.
            'batch_id' => $adjustment->batch_id,
            /** @var AdjustmentReason damaged | expired | missing | found | correction */
            'reason' => $adjustment->reason,
            // Below 0 = taken out.
            'quantity' => $adjustment->quantity,
            /** @var int|null All pieces, never below 0, with the value of that day. Null = nobody knew it. */
            'value_paise' => $adjustment->valuePaise(),
            /** @var ValueBasis|null cost | mrp */
            'value_basis' => $adjustment->value_basis,
            'note' => $adjustment->note,
            /** @var AdjustmentStatus saved | waiting for an approval | rejected | reversed */
            'status' => $adjustment->status,
            'created_by_id' => $adjustment->created_by_id,
            'created_by_name' => $adjustment->created_by_name,
            'created_at' => $adjustment->created_at->toIso8601String(),
            // Who approved or rejected it. Null for a small one.
            'decided_by_name' => $adjustment->decided_by_name,
            /** @var string|null */
            'decided_at' => $adjustment->decided_at?->toIso8601String(),
            // Why it was rejected.
            'decision_note' => $adjustment->decision_note,
            'reversed_by_name' => $adjustment->reversed_by_name,
            /** @var string|null */
            'reversed_at' => $adjustment->reversed_at?->toIso8601String(),
        ];
    }
}
