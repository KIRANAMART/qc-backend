<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Domain\Models\VendorApplicationEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A line of the vendor's History card: no staff names and no internal note.
 *
 * @property VendorApplicationEvent $resource
 */
final class OwnApplicationEventResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            /** What it became. submitted with a submit_count of 2 or more = "Sent again". */
            'status' => $this->resource->to_status,
            'submit_count' => $this->resource->submit_count,
            /** @var int How many things were asked for; 0 for other steps. */
            'changes_count' => count($this->resource->changes()),
            'happened_at' => $this->resource->happened_at->toIso8601String(),
        ];
    }
}
