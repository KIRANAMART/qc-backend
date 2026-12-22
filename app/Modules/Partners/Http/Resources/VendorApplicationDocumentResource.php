<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Domain\Models\VendorApplicationDocument;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A KYC file. Open it with a link from documents/{document}/link, which works for 5 minutes (KAN-316).
 *
 * @property VendorApplicationDocument $resource
 */
final class VendorApplicationDocumentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $document = $this->resource;

        return [
            'id' => $document->id,
            'type' => $document->type,
            'file_name' => $document->file_name,
            'mime_type' => $document->mime_type,
            'size_bytes' => $document->size_bytes,
            'uploaded_at' => $document->uploaded_at->toIso8601String(),
            'mark' => $document->mark,
            'marked_by' => $document->marked_by_name,
            'marked_at' => $document->marked_at?->toIso8601String(),
        ];
    }
}
