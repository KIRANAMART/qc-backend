<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use App\Modules\Catalog\Contracts\PackSizes\FindsSupplyFacts;
use App\Modules\Catalog\Contracts\PackSizes\SupplyFacts;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\LockStock;
use App\Modules\Inventory\Application\Stock\StockChange;
use App\Modules\Inventory\Domain\Enums\SupplyGroup;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\SellUntil;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * PATCH /admin/v1/inventory/batches/{stock_batch}: a wrong date or number, or a date for pieces that had none. Nothing moves, so
 * there is no line in the ledger; the audit log has the reason. Besides ChangeStock this is the only place that writes the
 * pieces of a batch: it splits one, and the sum stays.
 */
final class CorrectBatch
{
    public function __construct(
        private readonly LockStock $lock,
        private readonly FindsSupplyFacts $facts,
        private readonly ChangeStock $change,
        private readonly BlockOverdue $block,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(StockBatch $batch, BatchCorrection $new): StockBatch
    {
        return DB::transaction(function () use ($batch, $new): StockBatch {
            $item = $this->lock->one($batch->stock_item_id);
            $batch->refresh();
            if ($batch->version !== $new->version) {
                throw StockException::batchChangedByOthers();
            }
            $pieces = $new->pieces ?? $batch->pieces;
            if ($pieces > $batch->pieces || $batch->pieces === 0) {
                throw StockException::notInBatch($batch);
            }
            $facts = $this->facts->of([$batch->pack_size_id])[$batch->pack_size_id] ?? new SupplyFacts(null, null, null, SupplyGroup::Other->value);
            if ($new->expiresOn < $batch->received_on || $new->expiresOn > BatchDates::latest($facts)) {
                throw ValidationException::withMessages(['expires_on' => $new->expiresOn < $batch->received_on ? "These goods came on {$batch->received_on}, so the date can't be before it." : 'This date is too far away. Check the year.']);
            }
            // Worked out again below, with the new date.
            if ($batch->blocked > 0) {
                ($this->change)([StockChange::block($item, $batch->id, -$batch->blocked)]);
                $batch->refresh();
            }
            $before = ['batch_number' => $batch->batch_number, 'expires_on' => $batch->expires_on, 'pieces' => $batch->pieces];
            $fields = ['batch_number' => $new->batchNumber ?? $batch->batch_number, 'expires_on' => $new->expiresOn, 'sell_until' => SellUntil::of($new->expiresOn, $facts->shelfLifeDays), 'version' => $batch->version + 1];
            if ($pieces < $batch->pieces) {
                $batch->update(['pieces' => $batch->pieces - $pieces, 'version' => $batch->version + 1]);
                $batch = StockBatch::query()->create([...$batch->only(['stock_item_id', 'store_id', 'city_id', 'pack_size_id', 'product_id', 'mrp_paise', 'cost_paise', 'received_on', 'receipt_id', 'supplier_name']), ...$fields, 'pieces' => $pieces, 'version' => 1]);
            } else {
                $batch->update($fields);
            }
            ($this->block)([$item]);
            $this->audit->record('inventory', 'batch.corrected', 'stock_batch', $batch->id, $before,
                ['batch_number' => $batch->batch_number, 'expires_on' => $batch->expires_on, 'pieces' => $pieces], $new->reason, cityId: $batch->city_id, storeId: $batch->store_id);

            return $batch->refresh();
        });
    }
}
