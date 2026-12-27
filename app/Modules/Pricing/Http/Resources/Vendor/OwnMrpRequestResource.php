<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Vendor;

use App\Modules\Pricing\Domain\Models\MrpRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Your request for a new MRP.
 *
 * @property MrpRequest $resource
 */
final class OwnMrpRequestResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            /** @var string MR-000031 */
            'number' => $this->resource->displayNumber(),
            'pack_size_id' => $this->resource->pack_size_id,
            // In our catalog when you asked.
            'old_mrp_paise' => $this->resource->old_mrp_paise,
            'mrp_paise' => $this->resource->mrp_paise,
            'status' => $this->resource->status,
            /** @var string|null */
            'reject_reason' => $this->resource->reject_reason?->label(),
            // From our staff.
            'message' => $this->resource->message,
            'sent_by_name' => $this->resource->sent_by_name,
            'sent_at' => $this->resource->created_at->toIso8601String(),
            /** @var string|null */
            'decided_at' => $this->resource->decided_at?->toIso8601String(),
        ];
    }
}
