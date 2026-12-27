<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Prices;

use App\Modules\Pricing\Http\Requests\PricingRequest;

class BackToRuleRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'store_id' => ['required', 'ulid'],
            'pack_size_ids' => ['required', 'list', 'max:100'],
            'pack_size_ids.*' => ['required', 'ulid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['pack_size_ids.max' => 'Pick up to 100 at once. For more use a file.', 'pack_size_ids*' => 'Pick at least one product.'];
    }

    public function storeId(): string
    {
        return (string) $this->id('store_id');
    }

    /** @return list<string> */
    public function packSizeIds(): array
    {
        return $this->ids('pack_size_ids');
    }
}
