<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Batches;

use App\Modules\Inventory\Application\Batches\BatchFilters;
use App\Modules\Inventory\Domain\Enums\BatchTab;
use App\Modules\Inventory\Http\Requests\InventoryRequest;
use Illuminate\Validation\Rule;

final class ListBatchesRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: all stores you look after.
            'store_id' => ['sometimes', 'nullable', 'ulid'],
            // soon = the last day to sell is near (default) | take_off = it is over | no_date | all
            'tab' => ['sometimes', 'nullable', Rule::enum(BatchTab::class)],
            // For soon: the last day to sell is within so many days. Default: 7.
            'days' => ['sometimes', 'integer', 'min:0', 'max:365'],
            // A product (name, SKU, barcode), or a whole batch number.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): BatchFilters
    {
        return new BatchFilters($this->id('store_id'), BatchTab::tryFrom((string) $this->validated('tab')) ?? BatchTab::Soon,
            (int) ($this->validated('days') ?? config('inventory.batches.soon_days')), $this->text('search'), $this->perPage());
    }
}
