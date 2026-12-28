<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Batches\BatchView;
use App\Modules\Inventory\Domain\IndianDay;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Pieces of one product in one store that came together.
 *
 * @property BatchView $resource
 */
final class StockBatchResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $batch = $this->resource->batch;

        return [
            'id' => $batch->id,
            'stock_item' => new StockItemResource($this->resource->stock),
            // Null = nobody knows, for example pieces that were found in a count.
            'batch_number' => $batch->batch_number,
            // Best before.
            'expires_on' => $batch->expires_on,
            // The last day customers may get it. After it the pieces go off sale by themselves.
            'sell_until' => $batch->sell_until,
            /** @var int|null Until sell_until. 0 = today is the last day, below 0 = it is over. */
            'days_left' => $batch->sell_until === null ? null : (int) CarbonImmutable::parse(IndianDay::today())->diffInDays(CarbonImmutable::parse($batch->sell_until)),
            'pieces' => $batch->pieces,
            // Of these, off sale because the last day to sell is over. Take them out with an adjustment: reason expired and this batch.
            'blocked' => $batch->blocked,
            // On the pack.
            'mrp_paise' => $batch->mrp_paise,
            // Of one piece, with GST.
            'cost_paise' => $batch->cost_paise,
            /** @var int|null All pieces at cost. */
            'value_paise' => $batch->cost_paise === null ? null : $batch->pieces * $batch->cost_paise,
            'received_on' => $batch->received_on,
            'supplier_name' => $batch->supplier_name,
            // Send it back when you correct the batch.
            'version' => $batch->version,
        ];
    }
}
