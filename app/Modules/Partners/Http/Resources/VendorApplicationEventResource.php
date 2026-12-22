<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Domain\Models\VendorApplicationEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A line of the History card.
 *
 * @property VendorApplicationEvent $resource
 */
final class VendorApplicationEventResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $event = $this->resource;

        return [
            'id' => $event->id,
            /** What it became. submitted with a submit_count of 2 or more = "Resubmitted". */
            'status' => $event->to_status,
            'submit_count' => $event->submit_count,
            /** @var bool Done by the vendor, not by staff. */
            'by_vendor' => $event->staff_id === null,
            'by_name' => $event->by_name,
            /** What the vendor was asked to change; empty for other steps. */
            'requested_changes' => RequestedChangeResource::collection($event->changes()),
            'reject_reason' => $event->reject_reason,
            /** @var string|null Staff only. */
            'note' => $event->note,
            'happened_at' => $event->happened_at->toIso8601String(),
        ];
    }
}
