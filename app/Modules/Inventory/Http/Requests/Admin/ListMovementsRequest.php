<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin;

use App\Modules\Inventory\Application\Ledger\MovementFilters;
use App\Modules\Inventory\Domain\Enums\MovementType;
use App\Modules\Inventory\Http\Requests\InventoryRequest;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class ListMovementsRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'store_id' => ['required', 'ulid'],
            // The history of one product.
            'pack_size_id' => ['sometimes', 'nullable', 'ulid'],
            // Default: all.
            'types' => ['sometimes', 'nullable', 'list', 'max:20'],
            'types.*' => [Rule::enum(MovementType::class)],
            // A product (name, SKU, barcode), or a number like AD-000214 or SC-000015.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            // Movements of one staff member.
            'actor_id' => ['sometimes', 'nullable', 'ulid'],
            // First and last day, Indian time. Default: the last 7 days, up to 90. With pack_size_id: the last 30 days, up to 366.
            'from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            // From meta.next_cursor.
            'cursor' => ['sometimes', 'nullable', 'string', 'max:500'],
            // Default: 50.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkDays($validator, $this->defaultDays(), (int) config($this->filled('pack_size_id') ? 'inventory.movements.product_max_days' : 'inventory.movements.max_days'))];
    }

    public function filters(): MovementFilters
    {
        return new MovementFilters(
            storeId: (string) $this->id('store_id'),
            days: $this->days($this->defaultDays()),
            packSizeId: $this->id('pack_size_id'),
            types: array_values(array_map(fn (string $type): MovementType => MovementType::from($type), (array) ($this->validated('types') ?? []))),
            words: $this->text('search'),
            actorId: $this->id('actor_id'),
            perPage: $this->perPage(50),
        );
    }

    private function defaultDays(): int
    {
        return (int) config($this->filled('pack_size_id') ? 'inventory.movements.product_days' : 'inventory.movements.days');
    }
}
