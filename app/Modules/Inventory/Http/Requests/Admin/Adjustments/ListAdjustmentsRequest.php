<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Adjustments;

use App\Modules\Inventory\Application\Adjustments\AdjustmentFilters;
use App\Modules\Inventory\Domain\Enums\AdjustmentReason;
use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;
use App\Modules\Inventory\Http\Requests\InventoryRequest;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class ListAdjustmentsRequest extends InventoryRequest
{
    private const DAYS = 30;

    private const MAX_DAYS = 90;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: all stores you look after.
            'store_id' => ['sometimes', 'nullable', 'ulid'],
            // waiting: the oldest first, and always all of them, whatever the dates say.
            'status' => ['sometimes', 'nullable', Rule::enum(AdjustmentStatus::class)],
            'reason' => ['sometimes', 'nullable', Rule::enum(AdjustmentReason::class)],
            // A product (name, SKU, barcode), or a number like AD-000214.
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
        return [fn (Validator $validator) => $this->checkDays($validator, self::DAYS, self::MAX_DAYS)];
    }

    public function filters(): AdjustmentFilters
    {
        return new AdjustmentFilters($this->id('store_id'), AdjustmentStatus::tryFrom((string) $this->validated('status')),
            AdjustmentReason::tryFrom((string) $this->validated('reason')), $this->text('search'), $this->days(self::DAYS), $this->perPage());
    }
}
