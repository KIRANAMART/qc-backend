<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Receipts;

use App\Modules\Inventory\Application\Receipts\GoodsCount;
use App\Modules\Inventory\Domain\Enums\RefuseReason;
use App\Modules\Inventory\Http\Requests\InventoryRequest;
use Illuminate\Validation\Rule;

final class CountGoodsRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $most = (int) config('inventory.purchase_orders.max_pieces');

        return [
            // Pieces that were brought. 0 = nothing came, null = not counted after all.
            'came' => ['present', 'nullable', 'integer', 'min:0', "max:{$most}"],
            // Of these, given back to the driver. Default: 0.
            'refused' => ['sometimes', 'integer', 'min:0', "max:{$most}"],
            // damaged | wrong_product | short_date | not_ordered | other. Needed when pieces were refused.
            'refuse_reason' => [Rule::requiredIf(fn (): bool => (int) $this->input('refused') > 0), 'nullable', Rule::enum(RefuseReason::class)],
            // What we keep, by batch. Their pieces add up to came minus refused.
            'batches' => ['sometimes', 'list', 'max:'.config('inventory.receipts.max_batches_per_line')],
            'batches.*.pieces' => ['required', 'integer', 'min:1', "max:{$most}"],
            // Needed for medicines. Empty = the number of the receipt.
            'batches.*.batch_number' => ['nullable', 'string', 'max:40'],
            // Best before. Needed for food, medicines and everything with a shelf life; loose goods get it from the shelf life.
            'batches.*.expires_on' => ['nullable', 'date_format:Y-m-d'],
            // On the pack. Default: the MRP of the catalog. A lower one also lowers the price of the store.
            'batches.*.mrp_paise' => ['nullable', 'integer', 'min:1', 'max:100000000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['refuse_reason.required' => 'Say why pieces went back.'];
    }

    public function goods(): GoodsCount
    {
        $came = $this->validated('came');
        $refused = $came === null ? 0 : (int) ($this->validated('refused') ?? 0);

        return new GoodsCount($came === null ? null : (int) $came, $refused, $refused === 0 ? null : RefuseReason::from((string) $this->validated('refuse_reason')),
            $came === null ? [] : array_map(function (array $batch): array {
                $number = trim((string) ($batch['batch_number'] ?? ''));

                return ['pieces' => (int) $batch['pieces'], 'batch_number' => $number === '' ? null : $number, 'expires_on' => $batch['expires_on'] ?? null,
                    'mrp_paise' => isset($batch['mrp_paise']) ? (int) $batch['mrp_paise'] : null];
            }, array_values((array) ($this->validated('batches') ?? []))));
    }
}
