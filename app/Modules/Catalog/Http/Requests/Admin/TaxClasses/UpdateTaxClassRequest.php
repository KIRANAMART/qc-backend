<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\TaxClasses;

final class UpdateTaxClassRequest extends TaxClassRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // The version you loaded; 409 TAX_CLASS_VERSION_CONFLICT when someone changed the tax class since.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
