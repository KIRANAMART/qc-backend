<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Domain\Models\VendorEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A line of the vendor's History card.
 *
 * @property VendorEvent $resource
 */
final class VendorEventResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $event = $this->resource;

        return [
            'id' => $event->id,
            'type' => $event->type,
            /** @var list<string> Field names of the edit form (edited, location_edited); empty for other types. The values are in the audit log. */
            'changed_fields' => $event->changed_fields ?? [],
            /** @var string|null Only for the location types: its name at that time. */
            'location_name' => $event->location_name,
            /** Why it was suspended. The vendor sees it. */
            'reason' => $event->reason,
            /** @var string|null Staff only. */
            'note' => $event->note,
            'by_name' => $event->by_name,
            /** @var bool Done by the vendor in the vendor portal, not by our staff. */
            'by_vendor' => $event->staff_id === null,
            'happened_at' => $event->happened_at->toIso8601String(),
        ];
    }
}
