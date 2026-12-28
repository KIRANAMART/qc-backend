<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Receipts\ReceiptDetail;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property ReceiptDetail $resource */
final class GoodsReceiptDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'receipt' => new GoodsReceiptResource($this->resource->view),
            'lines' => GoodsReceiptLineResource::collection($this->resource->lines),
        ];
    }
}
