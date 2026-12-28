<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Batches;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class BatchesByStoreRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // For soon: the last day to sell is within so many days. Default: 7.
            'days' => ['sometimes', 'integer', 'min:0', 'max:365'],
        ];
    }

    public function daysAhead(): int
    {
        return (int) ($this->validated('days') ?? config('inventory.batches.soon_days'));
    }
}
