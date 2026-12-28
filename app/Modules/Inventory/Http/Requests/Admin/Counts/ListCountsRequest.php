<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Counts;

use App\Modules\Inventory\Domain\Enums\CountStatus;
use App\Modules\Inventory\Http\Requests\InventoryRequest;
use Illuminate\Validation\Rule;

final class ListCountsRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Default: all stores you look after.
            'store_id' => ['sometimes', 'nullable', 'ulid'],
            'status' => ['sometimes', 'nullable', Rule::enum(CountStatus::class)],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function storeId(): ?string
    {
        return $this->id('store_id');
    }

    public function status(): ?CountStatus
    {
        return CountStatus::tryFrom((string) $this->validated('status'));
    }

    public function size(): int
    {
        return $this->perPage();
    }
}
