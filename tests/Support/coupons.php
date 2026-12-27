<?php

declare(strict_types=1);

use App\Modules\Identity\Application\CustomerAuth\CustomerTokenIssuer;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Pricing\Contracts\Coupons\CouponOrder;
use App\Modules\Pricing\Contracts\Coupons\CouponRefused;
use App\Modules\Pricing\Contracts\Coupons\ReserveCoupon;
use App\Modules\Pricing\Contracts\Coupons\ReservedCoupon;
use App\Modules\Stores\Domain\Models\DarkStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
 * Helpers of the coupon tests (KAN-443). Orders (KAN-86) are not there yet, so the tests place them through the contract.
 */

require_once __DIR__.'/fees.php';
require_once __DIR__.'/shop.php';

const COUPONS = '/admin/v1/pricing/coupons';

const CART_COUPONS = '/customer/v1/pricing/coupons';

/** The form of ₹50 off from ₹299 for all cities, from now for 30 days, with some fields changed. */
function couponBody(array $fields = []): array
{
    return [...[
        'code' => 'SAVE50', 'type' => 'flat', 'amount_paise' => 5000, 'min_order_paise' => 29900,
        'starts_at' => now()->toIso8601String(), 'ends_at' => now()->addDays(30)->toIso8601String(),
        'total_limit' => null, 'per_customer_limit' => 1, 'scope_type' => 'all', 'is_listed' => true,
    ], ...$fields];
}

/** The form of 20% off up to ₹100. */
function percentBody(array $fields = []): array
{
    $body = couponBody(['code' => 'FRESH20', 'type' => 'percent', 'percent' => 20, 'max_discount_paise' => 10000, ...$fields]);
    unset($body['amount_paise']);

    return $body;
}

function couponOrder(string $code, ?Customer $customer = null, ?DarkStore $store = null, int $total = 40000, ?string $orderId = null): CouponOrder
{
    return new CouponOrder(
        $orderId ?? strtolower((string) Str::ulid()), 'KM-2612-'.random_int(100000, 999999), $customer->id ?? strtolower((string) Str::ulid()),
        $code, $store?->id, $store->city_id ?? priceCity()->id, $total,
    );
}

function placeWithCoupon(CouponOrder $order): ReservedCoupon
{
    return DB::transaction(fn (): ReservedCoupon => app(ReserveCoupon::class)->reserve($order));
}

/** The code of the reason, or null when the order was placed. */
function refusalOf(CouponOrder $order): ?string
{
    try {
        placeWithCoupon($order);

        return null;
    } catch (CouponRefused $refused) {
        return $refused->problem->code->value;
    }
}

function signedInShopper(Customer $customer): TestCase
{
    $token = app(CustomerTokenIssuer::class)->startSession($customer, '127.0.0.1', 'Pest')->accessToken;
    app('auth')->forgetGuards();

    return test()->withToken($token);
}

/** Nobody is signed in any more. */
function guest(): TestCase
{
    app('auth')->forgetGuards();

    return test()->flushHeaders();
}
