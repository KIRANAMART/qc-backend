<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use App\Modules\Pricing\Domain\Enums\CouponUseStatus;
use Carbon\CarbonImmutable;
use Database\Factories\CouponRedemptionFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One order that used a coupon. Written only by TakeCoupon and GiveCouponBack.
 *
 * @property string $id
 * @property string $coupon_id
 * @property string $order_id
 * @property string $order_number
 * @property string $customer_id
 * @property string|null $store_id null = only vendors deliver there
 * @property string $city_id
 * @property int $item_total_paise
 * @property int $discount_paise
 * @property CouponUseStatus $status
 * @property CarbonImmutable $placed_at
 * @property CarbonImmutable|null $given_back_at
 */
#[UseFactory(CouponRedemptionFactory::class)]
final class CouponRedemption extends Model
{
    /** @use HasFactory<CouponRedemptionFactory> */
    use HasFactory, HasUlids;

    public $timestamps = false;

    protected $table = 'pricing.coupon_redemptions';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'item_total_paise' => 'integer',
            'discount_paise' => 'integer',
            'status' => CouponUseStatus::class,
            'placed_at' => 'immutable_datetime',
            'given_back_at' => 'immutable_datetime',
        ];
    }
}
