<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Pricing\Domain\Models\PriceLimit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * How far below the MRP vendors may go.
 *
 * @property array{limit: PriceLimit, category: string|null} $resource
 */
final class LimitResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $limit = $this->resource['limit'];

        return [
            'id' => $limit->id,
            /** @var string|null Null = the default, for every category without its own limit. */
            'category_id' => $limit->category_id,
            'category_name' => $this->resource['category'],
            'max_discount_percent' => $limit->max_discount_percent,
            'changed_by_name' => $limit->updated_by_name,
            'changed_at' => $limit->updated_at->toIso8601String(),
            'version' => $limit->version,
        ];
    }
}
