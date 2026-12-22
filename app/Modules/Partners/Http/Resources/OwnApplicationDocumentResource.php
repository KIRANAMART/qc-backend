<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Domain\Models\VendorApplicationDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A KYC file as its vendor sees it: without the marks staff put on it.
 *
 * @property VendorApplicationDocument $resource
 */
final class OwnApplicationDocumentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'type' => $this->resource->type,
            'file_name' => $this->resource->file_name,
            'mime_type' => $this->resource->mime_type,
            'size_bytes' => $this->resource->size_bytes,
            'uploaded_at' => $this->resource->uploaded_at->toIso8601String(),
        ];
    }
}
