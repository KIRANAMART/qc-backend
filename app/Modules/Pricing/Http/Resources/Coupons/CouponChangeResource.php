<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Coupons;

use App\Modules\Pricing\Domain\Models\CouponChange;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One line of the history of a coupon. It can't be changed or deleted.
 *
 * @property CouponChange $resource
 */
final class CouponChangeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $change = $this->resource;

        return [
            'id' => $change->id,
            'action' => $change->action,
            'changed_at' => $change->changed_at->toIso8601String(),
            // Null: the system.
            'changed_by_name' => $change->actor_name,
            'note' => $change->note,
            /** @var list<string> Names of the values that are different, like "total_limit". Empty for a new coupon. */
            'changed_fields' => $change->before === null || $change->after === null ? [] : array_values(array_filter(array_keys($change->after), fn (string $field): bool => $change->after[$field] !== ($change->before[$field] ?? null))),
            /** @var CouponValuesResource|null Null: it was new. */
            'before' => $change->before === null ? null : new CouponValuesResource($change->before),
            /** @var CouponValuesResource|null Null: it was deleted. */
            'after' => $change->after === null ? null : new CouponValuesResource($change->after),
        ];
    }
}
