<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Coupons;

use App\Modules\Pricing\Http\Requests\PricingRequest;

final class SwitchCouponRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        // Why, for the change history.
        return ['note' => ['sometimes', 'nullable', 'string', 'max:200']];
    }

    public function note(): ?string
    {
        return $this->text('note');
    }
}
