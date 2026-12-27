<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Coupons;

/** An order that is being placed with a coupon. All values come from the server, never from the app. */
final readonly class CouponOrder
{
    /**
     * @param  string  $code  as the cart keeps it; small letters and spaces are fine
     * @param  string|null  $storeId  our store that delivers; null = only vendors deliver there
     * @param  int  $itemTotalPaise  selling prices with GST x quantity, before the coupon and without fees
     */
    public function __construct(
        public string $orderId,
        public string $orderNumber,
        public string $customerId,
        public string $code,
        public ?string $storeId,
        public string $cityId,
        public int $itemTotalPaise,
    ) {}
}
