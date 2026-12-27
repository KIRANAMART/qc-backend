<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Products;

use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;

/** The buttons "Make active" and "Hide". */
final class ProductVersionRequest extends CatalogChangeRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // The version you loaded; 409 PRODUCT_VERSION_CONFLICT when someone changed the product since.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
