<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Files;

use App\Modules\Pricing\Http\Requests\PricingRequest;

final class ListPriceFileRowsRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // problems: left out. look_again: below cost or far from today's price. changes: everything that is or will be saved.
            'show' => ['sometimes', 'in:problems,look_again,changes'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
