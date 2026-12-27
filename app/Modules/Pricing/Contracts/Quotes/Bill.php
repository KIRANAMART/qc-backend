<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Quotes;

/** The amounts of a bill, in paise and with GST. Worked out only by Domain\Quotes\BillCalculator. */
final readonly class Bill
{
    public function __construct(
        /** Selling prices x quantity, before the coupon and without fees. It decides the fees and the minimum of a coupon. */
        public int $itemTotalPaise,
        /** The same items at MRP; loose items at their price. */
        public int $mrpTotalPaise,
        public int $couponDiscountPaise,
        public int $deliveryFeePaise,
        public int $smallCartFeePaise,
        public int $handlingFeePaise,
        public int $toPayPaise,
        /** Off MRP and with the coupon. Free delivery is not counted. */
        public int $savingPaise,
        /** How much more in the cart makes delivery free; 0 = it is free, null = never free here. */
        public ?int $freeDeliveryMissingPaise,
        /** How much more in the cart ends the small cart fee; 0 = there is none. */
        public int $smallCartMissingPaise,
    ) {}
}
