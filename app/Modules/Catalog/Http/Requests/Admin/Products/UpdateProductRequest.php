<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Products;

final class UpdateProductRequest extends ProductRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // The version you loaded; 409 PRODUCT_VERSION_CONFLICT when someone changed the product since.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }

    /** The whole form every time, so a forgotten field never empties something. */
    protected function optional(): string
    {
        return 'present';
    }
}
