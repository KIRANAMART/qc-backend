<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Adjustments\ApprovalLimit;
use App\Modules\Inventory\Application\Stock\StockItemDetail;
use App\Modules\Inventory\Domain\Enums\ValueBasis;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One stock item with what the panel "Adjust stock" needs.
 *
 * @property StockItemDetail $resource
 */
final class StockItemDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'stock_item' => new StockItemResource($this->resource->view),
            /** @var int|null Buying cost of a piece with GST, else the MRP. Null = nobody knows, then every adjustment needs an approval. */
            'piece_value_paise' => $this->resource->value?->paise,
            /** @var ValueBasis|null cost | mrp */
            'value_basis' => $this->resource->value?->basis,
            /** @var int An adjustment worth more than this waits for somebody else. */
            'approval_above_paise' => ApprovalLimit::paise(),
        ];
    }
}
