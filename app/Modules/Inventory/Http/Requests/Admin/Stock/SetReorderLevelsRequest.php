<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Stock;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class SetReorderLevelsRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'store_id' => ['required', 'ulid'],
            'levels' => ['required', 'list', 'max:'.config('inventory.levels.max_at_once')],
            'levels.*.stock_item_id' => ['required', 'ulid', 'distinct:ignore_case'],
            // Null = no warning.
            'levels.*.reorder_level' => ['present', 'nullable', 'integer', 'min:0', 'max:'.config('inventory.levels.max')],
            // level_version of the stock item as you loaded it.
            'levels.*.version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function storeId(): string
    {
        return (string) $this->id('store_id');
    }

    /** @return array<string, array{level: int|null, version: int}> by stock item id */
    public function levels(): array
    {
        $levels = [];
        foreach ((array) $this->validated('levels') as $row) {
            $levels[strtolower($row['stock_item_id'])] = ['level' => $row['reorder_level'] === null ? null : (int) $row['reorder_level'], 'version' => (int) $row['version']];
        }

        return $levels;
    }
}
