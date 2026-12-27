<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Coupons;

use App\Modules\Pricing\Application\Coupons\Usage\UsageFilters;
use App\Modules\Pricing\Http\Requests\PricingRequest;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Validation\Validator;

/** The filters of the usage report. */
class CouponUsageRequest extends PricingRequest
{
    private const ZONE = 'Asia/Kolkata';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // First and last day the orders were placed, Indian time. Default: the last 30 days. At most 90 days.
            'from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            // Orders of one city, or of one store.
            'city_id' => ['sometimes', 'nullable', 'ulid', 'prohibits:store_id'],
            'store_id' => ['sometimes', 'nullable', 'ulid'],
        ];
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            [$from, $until] = $this->days();
            $most = (int) config('pricing.coupons.report_max_days');
            $days = (int) $from->diffInDays($until);
            if ($days > $most) {
                $validator->errors()->add('from', "Pick {$most} days or less. This is {$days} days.");
            } elseif ($days < 1) {
                $validator->errors()->add('from', 'Pick a first day that is not after the last day.');
            }
        }];
    }

    public function filters(): UsageFilters
    {
        [$from, $until] = $this->days();

        return new UsageFilters($from->utc(), $until->utc(), $this->id('city_id'), $this->id('store_id'));
    }

    /** @return array{CarbonImmutable, CarbonImmutable} the first day, and the day after the last one */
    private function days(): array
    {
        $to = $this->day('to') ?? CarbonImmutable::now(self::ZONE)->startOfDay();

        return [$this->day('from') ?? $to->subDays((int) config('pricing.coupons.report_days') - 1), $to->addDay()];
    }

    private function day(string $field): ?CarbonImmutable
    {
        $day = $this->input($field);

        return is_string($day) && $day !== '' ? CarbonImmutable::parse($day, self::ZONE)->startOfDay() : null;
    }
}
