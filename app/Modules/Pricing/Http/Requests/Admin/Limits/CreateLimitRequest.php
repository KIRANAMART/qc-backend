<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Limits;

use App\Modules\Pricing\Http\Requests\Admin\AllCitiesRequest;

final class CreateLimitRequest extends AllCitiesRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['category_id' => ['required', 'ulid'], 'max_discount_percent' => ['required', 'integer', 'min:1', 'max:90']];
    }

    public function categoryId(): string
    {
        return (string) $this->id('category_id');
    }
}
