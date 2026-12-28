<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Counts;

use App\Modules\Inventory\Application\Counts\CountChoice;
use App\Modules\Inventory\Domain\Enums\CountScope;
use App\Modules\Inventory\Http\Requests\InventoryRequest;
use Illuminate\Validation\Rule;

/** What to count, for the size and for the start. */
final class CountChoiceRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'store_id' => ['required', 'ulid'],
            // store: everything the store keeps.
            'scope' => ['required', Rule::enum(CountScope::class)],
            // Each with everything below it.
            'category_ids' => ['required_if:scope,categories', 'nullable', 'list', 'max:50'],
            'category_ids.*' => ['ulid'],
            'pack_size_ids' => ['required_if:scope,products', 'nullable', 'list', 'max:'.config('inventory.counts.max_chosen_products')],
            'pack_size_ids.*' => ['ulid'],
        ];
    }

    public function choice(): CountChoice
    {
        $scope = CountScope::from((string) $this->validated('scope'));

        return new CountChoice((string) $this->id('store_id'), $scope,
            $scope === CountScope::Categories ? $this->ids('category_ids') : [], $scope === CountScope::Products ? $this->ids('pack_size_ids') : []);
    }
}
