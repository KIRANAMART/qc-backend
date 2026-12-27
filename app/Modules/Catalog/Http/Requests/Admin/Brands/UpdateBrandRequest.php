<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Brands;

use App\Modules\Catalog\Domain\Models\Brand;

final class UpdateBrandRequest extends BrandRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // The version you loaded; 409 BRAND_VERSION_CONFLICT when someone changed the brand since.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    protected function savedImageId(): ?string
    {
        $brand = $this->route('brand');

        return $brand instanceof Brand ? $brand->image_id : null;
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
