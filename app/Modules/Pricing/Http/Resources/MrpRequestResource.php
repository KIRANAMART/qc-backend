<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources;

use App\Modules\Catalog\Contracts\Photos\KeepsPackPhotos;
use App\Modules\Pricing\Application\MrpRequests\MrpRequestView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A vendor has packs with a higher printed MRP.
 *
 * @property MrpRequestView $resource
 */
final class MrpRequestResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $asked = $this->resource->request;
        [$packSize, $vendor] = [$this->resource->packSize, $this->resource->vendor];

        return [
            'id' => $asked->id,
            /** @var string MR-000031 */
            'number' => $asked->displayNumber(),
            'status' => $asked->status,
            /** @var PackSizeResource|null With the MRP of today. */
            'pack_size' => $packSize === null ? null : new PackSizeResource([$packSize, $this->resource->picture]),
            'old_mrp_paise' => $asked->old_mrp_paise,
            'mrp_paise' => $asked->mrp_paise,
            /** @var string Photo of the printed MRP, a link of a few minutes. */
            'photo_url' => app(KeepsPackPhotos::class)->url($asked->photo_key),
            /** @var array{id: string, number: string, name: string}|null */
            'vendor' => $vendor === null ? null : ['id' => $vendor->id, 'number' => $vendor->number, 'name' => $vendor->name],
            'also_asked_by' => $this->resource->alsoAskedBy,
            'sent_at' => $asked->created_at->toIso8601String(),
            'sent_by_name' => $asked->sent_by_name,
            'reject_reason' => $asked->reject_reason,
            'message' => $asked->message,
            'decided_by_name' => $asked->decided_by_name,
            /** @var string|null */
            'decided_at' => $asked->decided_at?->toIso8601String(),
        ];
    }
}
