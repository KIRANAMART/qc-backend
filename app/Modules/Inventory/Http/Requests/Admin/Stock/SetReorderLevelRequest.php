<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Stock;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class SetReorderLevelRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Low when so many or fewer are available. Null = no warning.
            'reorder_level' => ['present', 'nullable', 'integer', 'min:0', 'max:'.config('inventory.levels.max')],
            // level_version of the stock item as you loaded it.
            'version' => ['required', 'integer', 'min:1'],
            // true = the same level in all stores of this city that keep the product and that you look after.
            'all_city_stores' => ['sometimes', 'boolean'],
        ];
    }

    public function level(): ?int
    {
        $level = $this->validated('reorder_level');

        return $level === null ? null : (int) $level;
    }
}
