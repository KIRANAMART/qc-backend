<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Pricing\Contracts\Coupons\CouponOrder;
use App\Modules\Pricing\Contracts\Coupons\ReleaseCoupon;
use App\Modules\Pricing\Contracts\Coupons\ReserveCoupon;
use App\Modules\Pricing\Domain\Models\Coupon;
use App\Modules\Pricing\Domain\Models\CouponRedemption;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * KAN-476, KAN-478: an order takes one use of a coupon, a cancelled one gives it back, and two orders never get the last use.
 */

require_once __DIR__.'/../../Support/coupons.php';

uses(RefreshDatabase::class);

it('takes one use for an order', function (): void {
    $store = priceStore();
    $coupon = Coupon::factory()->percent(20, 10000)->at($store)->create(['code' => 'FRESH20', 'total_limit' => 5]);
    $reserved = placeWithCoupon($order = couponOrder('fresh20', Customer::factory()->create(), $store, 32700));

    expect($reserved)->couponId->toBe($coupon->id)->code->toBe('FRESH20')->discountPaise->toBe(6500)
        ->and($coupon->refresh())->used_count->toBe(1)->first_used_at->not->toBeNull()->version->toBe(1)
        ->and(CouponRedemption::query()->sole())->order_id->toBe($order->orderId)->store_id->toBe($store->id)->item_total_paise->toBe(32700)->status->value->toBe('counted');
    // The same order once more takes nothing.
    expect(placeWithCoupon($order))->toEqual($reserved)->and($coupon->refresh()->used_count)->toBe(1);
});

it('refuses with the reason, and takes nothing', function (): void {
    $neha = Customer::factory()->create();
    $coupon = Coupon::factory()->create(['code' => 'SAVE50', 'per_customer_limit' => 1, 'total_limit' => 2]);

    expect(refusalOf(couponOrder('SAVE50', $neha)))->toBeNull()
        ->and(refusalOf(couponOrder('SAVE50', $neha)))->toBe('COUPON_ALREADY_USED')
        ->and(refusalOf(couponOrder('SAVE50', total: 29800)))->toBe('COUPON_MIN_ORDER')
        ->and(refusalOf(couponOrder('NOTHING1')))->toBe('COUPON_NOT_FOUND')
        ->and(refusalOf(couponOrder('SAVE50')))->toBeNull()
        ->and(refusalOf(couponOrder('SAVE50')))->toBe('COUPON_USED_UP')
        ->and($coupon->refresh()->used_count)->toBe(2)->and(CouponRedemption::query()->count())->toBe(2);
});

it('gives the use back once', function (): void {
    $neha = Customer::factory()->create();
    $coupon = Coupon::factory()->create(['code' => 'SAVE50', 'per_customer_limit' => 1, 'total_limit' => 1]);
    placeWithCoupon($order = couponOrder('SAVE50', $neha));
    $release = app(ReleaseCoupon::class);

    expect($release->release($order->orderId))->toBeTrue()->and($release->release($order->orderId))->toBeFalse()->and($release->release('01jgaaaaaaaaaaaaaaaaaaaaaa'))->toBeFalse()
        ->and($coupon->refresh())->used_count->toBe(0)->first_used_at->not->toBeNull()
        ->and(CouponRedemption::query()->sole())->status->value->toBe('given_back')->given_back_at->not->toBeNull()
        // The customer and everybody else can use it again, only not for the cancelled order.
        ->and(fn () => placeWithCoupon($order))->toThrow(LogicException::class)
        ->and(refusalOf(couponOrder('SAVE50', $neha)))->toBeNull();
});

it('loses the use together with a failed order', function (): void {
    $coupon = Coupon::factory()->create(['code' => 'SAVE50']);
    try {
        DB::transaction(function (): never {
            app(ReserveCoupon::class)->reserve(couponOrder('SAVE50'));
            throw new RuntimeException('Out of stock.');
        });
    } catch (RuntimeException) {
        // The order was not placed.
    }
    expect($coupon->refresh()->used_count)->toBe(0)->and(CouponRedemption::query()->count())->toBe(0);
});

it('never lets the database go over the total', function (): void {
    $coupon = Coupon::factory()->create(['total_limit' => 1, 'used_count' => 1]);
    expect(fn () => DB::transaction(fn () => $coupon->update(['used_count' => 2])))->toThrow(QueryException::class);
});

it('lets the second order wait for the first, and gives the last use only once', function (string $end, ?string $answer, int $used): void {
    // Two real connections, because RefreshDatabase keeps the normal one inside a transaction. So this test cleans up itself.
    $normal = DB::getDefaultConnection();
    config(['database.connections.first' => config("database.connections.{$normal}"), 'database.connections.second' => config("database.connections.{$normal}")]);
    $city = priceCity()->id;
    $order = fn () => new CouponOrder(strtolower((string) Str::ulid()), 'KM-2612-000001', strtolower((string) Str::ulid()), 'LASTONE', null, $city, 40000);

    try {
        DB::setDefaultConnection('first');
        $coupon = Coupon::factory()->create(['code' => 'LASTONE', 'total_limit' => 1]);
        DB::beginTransaction();
        app(ReserveCoupon::class)->reserve($order());

        DB::setDefaultConnection('second');
        DB::statement("set lock_timeout = '300ms'");
        // It waits before it reads the numbers, not only when it writes: 55P03 is the timeout of a lock.
        try {
            placeWithCoupon($order());
            $waited = 'did not wait';
        } catch (QueryException $e) {
            $waited = $e->getCode().' '.$e->getSql();
        }
        expect($waited)->toStartWith('55P03 select')->toEndWith('for update');

        DB::connection('first')->{$end}();
        expect(refusalOf($order()))->toBe($answer)->and($coupon->fresh()?->used_count)->toBe($used)
            ->and(CouponRedemption::query()->where('coupon_id', $coupon->id)->count())->toBe(1);
    } finally {
        while (DB::connection('first')->transactionLevel() > 0) {
            DB::connection('first')->rollBack();
        }
        DB::connection('first')->table('pricing.coupon_redemptions')->delete();
        DB::connection('first')->table('pricing.coupons')->delete();
        DB::setDefaultConnection($normal);
        DB::purge('first');
        DB::purge('second');
    }
})->with(['the first order is placed' => ['commit', 'COUPON_USED_UP', 1], 'the first order fails' => ['rollBack', null, 1]]);
