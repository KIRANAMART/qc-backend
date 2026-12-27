<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A city or store where a coupon works.
 *
 * @property string $coupon_id
 * @property string $place_id
 * @property string $city_id the city itself, or the city of the store
 */
final class CouponPlace extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'pricing.coupon_places';

    protected $primaryKey = null;

    protected $guarded = [];
}
