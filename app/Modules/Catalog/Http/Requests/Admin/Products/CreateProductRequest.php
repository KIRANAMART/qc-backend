<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\Products;

final class CreateProductRequest extends ProductRequest
{
    protected function optional(): string
    {
        return 'sometimes';
    }
}
