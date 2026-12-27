<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Customer;

final class CheckCouponRequest extends ListCartCouponsRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        // Small letters and spaces are fine.
        return ['code' => ['required', 'string', 'max:60'], ...parent::rules()];
    }

    public function code(): string
    {
        return (string) $this->validated('code');
    }
}
