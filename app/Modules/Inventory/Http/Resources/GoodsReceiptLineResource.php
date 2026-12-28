<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Batches\BatchDates;
use App\Modules\Inventory\Application\Receipts\ReceiptLineView;
use App\Modules\Inventory\Domain\Enums\RefuseReason;
use App\Modules\Inventory\Domain\Enums\SupplyGroup;
use App\Modules\Inventory\Domain\SellUntil;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property ReceiptLineView $resource */
final class GoodsReceiptLineResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        [$line, $packSize, $facts] = [$this->resource->line, $this->resource->packSize, $this->resource->facts];
        $mrp = $packSize?->mrpPaise;

        return [
            'id' => $line->id,
            /** @var StockPackSizeResource|null Null = removed from the catalog. */
            'pack_size' => $packSize === null ? null : new StockPackSizeResource([$packSize, $this->resource->picture]),
            // As on the order.
            'product_name' => $line->orderLine->product_name,
            // Pieces that were still to come when the counting started.
            'expected' => $line->expected,
            /** @var int Most pieces that can be kept, a few more than ordered. */
            'may_keep' => $line->orderLine->mayStillKeep(),
            /** @var int|null MRP of the catalog, for packs that have the same. */
            'mrp_paise' => $mrp,
            /** @var bool Medicines. */
            'needs_batch_number' => $facts?->group === SupplyGroup::Medicines->value,
            /** @var bool Loose goods get it from the shelf life. */
            'needs_date' => $facts !== null && BatchDates::isNeeded($facts) && ! ($packSize?->loose === true && $facts->shelfLifeDays !== null),
            /** @var int|null */
            'shelf_life_days' => $facts?->shelfLifeDays,
            // Null = not counted yet.
            'came' => $line->came,
            'refused' => $line->refused,
            /** @var RefuseReason|null damaged | wrong_product | short_date | not_ordered | other */
            'refuse_reason' => $line->refuse_reason,
            /** @var list<array{pieces: int, batch_number: string|null, expires_on: string|null, sell_until: string|null, mrp_paise: int|null, mrp_is_higher: bool}> mrp_is_higher: the catalog team has to change the MRP before we can ask more. */
            'batches' => array_map(fn (array $batch): array => [
                'pieces' => $batch['pieces'], 'batch_number' => $batch['batch_number'], 'expires_on' => $batch['expires_on'],
                'sell_until' => $batch['expires_on'] === null ? null : SellUntil::of($batch['expires_on'], $facts?->shelfLifeDays),
                'mrp_paise' => $batch['mrp_paise'], 'mrp_is_higher' => $mrp !== null && $batch['mrp_paise'] !== null && $batch['mrp_paise'] > $mrp,
            ], $line->batches),
            'counted_by_name' => $line->counted_by_name,
            /** @var string|null */
            'counted_at' => $line->counted_at?->toIso8601String(),
        ];
    }
}
