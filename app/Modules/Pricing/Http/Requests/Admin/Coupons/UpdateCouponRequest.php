<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Coupons;

use App\Modules\Pricing\Application\Coupons\CouponAccess;
use App\Modules\Pricing\Application\Coupons\CouponData;

final class UpdateCouponRequest extends CouponRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Of the coupon as you loaded it. Orders that use it don't change the version.
            'version' => ['required', 'integer', 'min:1'],
            // Why, for the change history.
            'change_note' => ['sometimes', 'nullable', 'string', 'max:200'],
        ];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }

    public function changeNote(): ?string
    {
        return $this->text('change_note');
    }

    protected function saved(): CouponData
    {
        return CouponData::of(app(CouponAccess::class)->find(strtolower((string) $this->route('coupon'))));
    }
}
