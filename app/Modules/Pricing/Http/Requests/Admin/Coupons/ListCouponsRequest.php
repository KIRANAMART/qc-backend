<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Coupons;

use App\Modules\Pricing\Application\Coupons\CouponFilters;
use App\Modules\Pricing\Domain\Enums\CouponTab;
use App\Modules\Pricing\Http\Requests\PricingRequest;
use Illuminate\Validation\Rule;

final class ListCouponsRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // finished: used up, ended or switched off. Default: live.
            'status' => ['sometimes', Rule::enum(CouponTab::class)],
            // Part of the code or of the discount, like "save" or "20% off".
            'search' => ['sometimes', 'nullable', 'string', 'min:2', 'max:60'],
            // Coupons that work in this city, or in this store. Also finds those for all cities.
            'city_id' => ['sometimes', 'nullable', 'ulid', 'prohibits:store_id'],
            'store_id' => ['sometimes', 'nullable', 'ulid'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function filters(): CouponFilters
    {
        return new CouponFilters(CouponTab::from((string) ($this->validated('status') ?? 'live')), $this->text('search'), $this->id('city_id'), $this->id('store_id'),
            (int) ($this->validated('page') ?? 1), (int) ($this->validated('per_page') ?? 20));
    }
}
