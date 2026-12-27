<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Limits;

use App\Modules\Pricing\Http\Requests\Admin\AllCitiesRequest;

final class UpdateLimitRequest extends AllCitiesRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['max_discount_percent' => ['required', 'integer', 'min:1', 'max:90'], 'version' => ['required', 'integer', 'min:1']];
    }
}
