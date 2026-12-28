<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Adjustments\AdjustmentDetail;
use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One adjustment with what helps to decide about it.
 *
 * @property AdjustmentDetail $resource
 */
final class StockAdjustmentDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $adjustment = $this->resource->view->adjustment;

        return [
            'adjustment' => new StockAdjustmentResource($this->resource->view),
            /** @var int|null On hand after an approval now. Null when it does not wait. */
            'on_hand_after' => $adjustment->status === AdjustmentStatus::Waiting ? $this->resource->view->stock->item->on_hand + $adjustment->quantity : null,
            /** @var array{days: int, adjustments: int, pieces: int, value_paise: int} Others saved in this store for the same reason in the last days. */
            'same_reason' => $this->resource->sameReason,
            /** @var bool You made it, so only a super admin may also decide about it. */
            'is_yours' => $this->resource->isOwn,
        ];
    }
}
