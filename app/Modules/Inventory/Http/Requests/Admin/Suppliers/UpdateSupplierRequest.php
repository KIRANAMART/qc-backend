<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Suppliers;

final class UpdateSupplierRequest extends SaveSupplierRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...parent::rules(),
            // As the screen loaded it.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
