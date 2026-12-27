<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Coupons;

use App\Modules\Pricing\Domain\Enums\CouponUseStatus;
use Illuminate\Validation\Rule;

final class ListCouponUsesRequest extends CouponUsageRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Default: both.
            'status' => ['sometimes', 'nullable', Rule::enum(CouponUseStatus::class)],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function useStatus(): ?CouponUseStatus
    {
        return CouponUseStatus::tryFrom((string) $this->validated('status'));
    }

    public function page(): int
    {
        return (int) ($this->validated('page') ?? 1);
    }

    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? 20);
    }
}
