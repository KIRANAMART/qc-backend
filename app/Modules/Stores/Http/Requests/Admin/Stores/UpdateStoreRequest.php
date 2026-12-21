<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\Stores;

use App\Modules\Stores\Domain\Models\DarkStore;
use Illuminate\Validation\Rule;

final class UpdateStoreRequest extends StoreRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $store = $this->route('store');

        return [
            ...parent::rules(),
            // Optional, and only the store's own city: it can't change, the code uses it.
            'city_id' => ['sometimes', Rule::in($store instanceof DarkStore ? [$store->city_id] : [])],
            // The version you loaded; 409 STORE_VERSION_CONFLICT when someone changed the store since.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [...parent::messages(), 'city_id.*' => 'The city can not change, the store code uses it.'];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
