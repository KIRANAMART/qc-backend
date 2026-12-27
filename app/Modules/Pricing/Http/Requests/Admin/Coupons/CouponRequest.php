<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Coupons;

use App\Modules\Pricing\Application\Coupons\CouponData;
use App\Modules\Pricing\Domain\Coupons\CouponCode;
use App\Modules\Pricing\Domain\Coupons\Discount;
use App\Modules\Pricing\Domain\Enums\CouponType;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Http\Requests\PricingRequest;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** The coupon form: add, copy and change. */
class CouponRequest extends PricingRequest
{
    private const ZONE = 'Asia/Kolkata';

    /** Before validation, so "save50" and "SAVE50" are the same code everywhere. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => CouponCode::clean($this->input('code'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $time = ['required', 'date_format:Y-m-d\TH:i:sP,Y-m-d\TH:i:s\Z,Y-m-d\TH:i:s.v\Z'];

        return [
            // 4 to 15 letters and numbers, saved in capitals.
            'code' => ['required', 'string', 'regex:/\A[A-Z0-9]{4,15}\z/'],
            // flat: a fixed amount. percent: a percentage with a maximum.
            'type' => ['required', Rule::enum(CouponType::class)],
            // Flat only. Whole rupees, 100 to 500000, less than min_order_paise.
            'amount_paise' => ['required_if:type,flat', 'prohibited_unless:type,flat', 'nullable', 'integer', 'between:100,500000', 'multiple_of:100', 'lt:min_order_paise'],
            // Percent only. 1 to 90.
            'percent' => ['required_if:type,percent', 'prohibited_unless:type,percent', 'nullable', 'integer', 'between:1,90'],
            // Percent only: the largest discount for one order. Whole rupees, 100 to 500000.
            'max_discount_paise' => ['required_if:type,percent', 'prohibited_unless:type,percent', 'nullable', 'integer', 'between:100,500000', 'multiple_of:100'],
            // Item total with GST, before the coupon and without fees. Whole rupees, 0 for every order.
            'min_order_paise' => ['required', 'integer', 'between:0,5000000', 'multiple_of:100'],
            // With a time zone, to the minute. Not before today.
            'starts_at' => $time,
            // The last minute it works, up to its last second. At most 1 year after the start.
            'ends_at' => $time,
            // Orders of all customers together. Null: no limit.
            'total_limit' => ['present', 'nullable', 'integer', 'between:1,1000000'],
            // Orders for each customer. Null: no limit.
            'per_customer_limit' => ['present', 'nullable', 'integer', 'between:1,10'],
            // Everywhere, in cities (all stores there), or in stores.
            'scope_type' => ['required', Rule::enum(RuleScope::class)],
            // Cities or stores, up to 50. Leave it out for all cities.
            'place_ids' => ['array', 'max:50', 'required_unless:scope_type,all', 'prohibited_if:scope_type,all'],
            'place_ids.*' => ['ulid'],
            // False: only people who know the code can use it.
            'is_listed' => ['required', 'boolean'],
            // Customers never see it.
            'staff_note' => ['sometimes', 'nullable', 'string', 'max:200'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.*' => 'Use 4 to 15 letters and numbers, no spaces or signs.',
            'amount_paise.lt' => 'Must be less than the item total it needs.',
            'amount_paise.*' => 'Enter whole rupees, 1 to 5,000.',
            'percent.*' => 'Enter 1 to 90.',
            'max_discount_paise.*' => 'Enter the largest discount for one order, 1 to 5,000 whole rupees.',
            'min_order_paise.*' => 'Enter whole rupees, 0 for every order, up to 50,000.',
            'starts_at.*' => 'Pick a start date and time.',
            'ends_at.*' => 'Pick an end date and time.',
            'total_limit.*' => 'Enter 1 to 10,00,000 or leave it empty.',
            'per_customer_limit.*' => 'Enter 1 to 10 or leave it empty.',
            'place_ids.max' => 'Pick up to 50 places.',
            'place_ids.prohibited_if' => 'A coupon for all cities has no places of its own.',
            'place_ids.*' => 'Pick at least one city or store.',
        ];
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['starts_at', 'ends_at'])) {
                return;
            }
            [$starts, $ends, $saved] = [$this->startsAt(), $this->endsAt(), $this->saved()];
            // A date that was fine when it was saved stays fine, so a finished coupon can still get a note.
            if ($saved?->startsAt != $starts && $starts < CarbonImmutable::now(self::ZONE)->startOfDay()) {
                $validator->errors()->add('starts_at', "Can't be in the past.");
            }
            if ($ends <= $starts) {
                $validator->errors()->add('ends_at', 'Must be after the start.');
            } elseif ($saved?->endsAt != $ends && $ends < CarbonImmutable::now()) {
                $validator->errors()->add('ends_at', "Can't be in the past. To stop a coupon now, switch it off.");
            } elseif ($ends > $starts->addYear()) {
                $validator->errors()->add('ends_at', 'At most 1 year after the start.');
            }
        }];
    }

    public function form(): CouponData
    {
        $type = CouponType::from((string) $this->validated('type'));
        $places = $this->ids('place_ids');
        sort($places);

        return new CouponData(
            code: (string) $this->validated('code'),
            discount: new Discount($type, (int) $this->validated($type === CouponType::Flat ? 'amount_paise' : 'percent'), $this->number('max_discount_paise'), (int) $this->validated('min_order_paise')),
            startsAt: $this->startsAt(),
            endsAt: $this->endsAt(),
            totalLimit: $this->number('total_limit'),
            perCustomerLimit: $this->number('per_customer_limit'),
            scope: RuleScope::from((string) $this->validated('scope_type')),
            placeIds: $places,
            listed: (bool) $this->validated('is_listed'),
            staffNote: $this->text('staff_note'),
        );
    }

    /** The values before a change. */
    protected function saved(): ?CouponData
    {
        return null;
    }

    private function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $this->input('starts_at'))->utc()->startOfMinute();
    }

    private function endsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse((string) $this->input('ends_at'))->utc()->startOfMinute()->addSeconds(59);
    }

    private function number(string $field): ?int
    {
        $value = $this->validated($field);

        return $value === null ? null : (int) $value;
    }
}
