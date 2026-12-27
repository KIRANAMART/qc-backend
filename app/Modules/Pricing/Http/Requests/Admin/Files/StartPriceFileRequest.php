<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Files;

use App\Modules\Pricing\Http\Requests\PricingRequest;

final class StartPriceFileRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        // true = the prices below cost or far from today's are right.
        return ['confirm_look_again' => ['sometimes', 'boolean']];
    }
}
