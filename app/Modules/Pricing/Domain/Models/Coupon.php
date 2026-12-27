<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use App\Modules\Pricing\Domain\Coupons\CouponTerms;
use App\Modules\Pricing\Domain\Coupons\Discount;
use App\Modules\Pricing\Domain\Enums\CouponType;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use Carbon\CarbonImmutable;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A code that lowers the item total of one order. The rules are in terms().
 *
 * @property string $id
 * @property string $code
 * @property CouponType $type
 * @property int|null $amount_paise flat only
 * @property int|null $percent percent only, like max_discount_paise
 * @property int|null $max_discount_paise
 * @property int $min_order_paise
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at the last second it works
 * @property int|null $total_limit null = no limit
 * @property int|null $per_customer_limit null = no limit
 * @property int $used_count orders that hold a use now
 * @property CarbonImmutable|null $first_used_at stays when every use was given back
 * @property RuleScope $scope_type
 * @property bool $is_listed false = only for people who know the code
 * @property string|null $staff_note
 * @property CarbonImmutable|null $switched_off_at
 * @property int $version
 * @property string|null $created_by_id
 * @property string|null $created_by_name
 * @property string|null $updated_by_id
 * @property string|null $updated_by_name
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, CouponPlace> $places
 */
#[UseFactory(CouponFactory::class)]
final class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory, HasUlids;

    protected $table = 'pricing.coupons';

    protected $guarded = [];

    protected $attributes = ['used_count' => 0, 'version' => 1];

    /** @return HasMany<CouponPlace, $this> */
    public function places(): HasMany
    {
        return $this->hasMany(CouponPlace::class)->orderBy('place_id');
    }

    /** @return list<string> */
    public function placeIds(): array
    {
        return array_values($this->places->pluck('place_id')->all());
    }

    public function discount(): Discount
    {
        return new Discount($this->type, (int) ($this->type === CouponType::Flat ? $this->amount_paise : $this->percent), $this->max_discount_paise, $this->min_order_paise);
    }

    public function terms(): CouponTerms
    {
        return new CouponTerms($this->discount(), $this->starts_at, $this->ends_at, $this->total_limit, $this->per_customer_limit, $this->used_count,
            $this->scope_type, $this->placeIds(), $this->switched_off_at !== null);
    }

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'amount_paise' => 'integer',
            'percent' => 'integer',
            'max_discount_paise' => 'integer',
            'min_order_paise' => 'integer',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'total_limit' => 'integer',
            'per_customer_limit' => 'integer',
            'used_count' => 'integer',
            'first_used_at' => 'immutable_datetime',
            'scope_type' => RuleScope::class,
            'is_listed' => 'boolean',
            'switched_off_at' => 'immutable_datetime',
            'version' => 'integer',
        ];
    }
}
