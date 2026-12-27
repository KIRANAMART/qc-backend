<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Prices;

final class CopyPricesRequest extends BackToRuleRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'to_store_ids' => ['required', 'list', 'max:200'],
            'to_store_ids.*' => ['required', 'ulid'],
            // true = yes, changes of more than 50% are right.
            'confirm_unusual' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [...parent::messages(), 'to_store_ids*' => 'Pick at least one store.'];
    }

    /** @return list<string> */
    public function toStoreIds(): array
    {
        return $this->ids('to_store_ids');
    }
}
