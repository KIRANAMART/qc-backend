<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Vendor;

use App\Modules\Catalog\Application\VendorRequests\VendorRequestRow;
use App\Modules\Catalog\Domain\Models\VendorProductRequestSize;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of "My requests".
 *
 * @property VendorRequestRow $resource
 */
final class OwnProductRequestListItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $sent = $this->resource->request;

        return [
            'id' => $sent->id,
            /** @var string NP-000214. Works in the address too. */
            'number' => $sent->displayNumber(),
            'status' => $sent->status,
            'name' => $sent->name,
            'brand_name' => $sent->brand_name,
            /** @var list<string> "500 g" */
            'sizes' => $sent->sizes->map(fn (VendorProductRequestSize $size): string => $size->label())->values()->all(),
            /** @var string|null Main photo. The link ends after a few minutes. */
            'photo_url' => $this->resource->photoUrl,
            'sent_at' => $sent->sent_at->toIso8601String(),
            'sent_by' => $sent->sent_by_name,
            'reject_reason' => $sent->reject_reason,
            /** @var string|null The name you sell it under, once approved. */
            'product_name' => $sent->product?->name,
            'withdrawn_at' => $sent->withdrawn_at?->toIso8601String(),
            'withdrawn_by' => $sent->withdrawn_by_name,
            /** @var bool Taken back, or rejected for a reason you can fix, and not sent again yet. */
            'can_send_again' => $sent->next === null && $sent->canSendAgain(),
        ];
    }
}
