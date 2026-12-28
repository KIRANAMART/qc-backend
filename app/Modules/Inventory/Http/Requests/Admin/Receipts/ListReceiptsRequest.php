<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Receipts;

use App\Modules\Inventory\Application\Receipts\ReceiptFilters;
use App\Modules\Inventory\Domain\Enums\ReceiptStatus;
use App\Modules\Inventory\Http\Requests\InventoryRequest;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class ListReceiptsRequest extends InventoryRequest
{
    private const DAYS = 30;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: all stores you look after.
            'store_id' => ['sometimes', 'nullable', 'ulid'],
            // counting | finished | thrown_away. Default: all.
            'status' => ['sometimes', 'nullable', Rule::enum(ReceiptStatus::class)],
            // A number like GR-000037 or PO-000046, or part of the supplier or invoice number.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            // First and last day, Indian time. Default: the last 30 days. Up to 90 days.
            'from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkDays($validator, self::DAYS, (int) config('inventory.receipts.max_days'))];
    }

    public function filters(): ReceiptFilters
    {
        return new ReceiptFilters($this->id('store_id'), ReceiptStatus::tryFrom((string) $this->validated('status')), $this->text('search'), $this->days(self::DAYS), $this->perPage());
    }
}
