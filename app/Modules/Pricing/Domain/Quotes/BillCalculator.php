<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Quotes;

use App\Modules\Pricing\Contracts\Quotes\Bill;
use App\Modules\Pricing\Contracts\Quotes\FeeTable;

/** Adds up a bill, in whole paise. Nothing is rounded here: prices, fees and the discount are whole paise already. */
final class BillCalculator
{
    /** @param  int  $couponDiscountPaise  never more than the item total counts */
    public static function bill(int $itemTotalPaise, int $mrpTotalPaise, int $couponDiscountPaise, FeeTable $fees): Bill
    {
        $discount = min($couponDiscountPaise, $itemTotalPaise);
        $empty = $itemTotalPaise === 0;
        $delivery = $empty ? 0 : self::deliveryFee($itemTotalPaise, $fees);
        $isSmall = $fees->smallCart !== null && $itemTotalPaise < $fees->smallCart['below_paise'];
        $smallCart = $isSmall && ! $empty ? $fees->smallCart['fee_paise'] : 0;
        $handling = $empty ? 0 : $fees->handlingPaise;

        return new Bill(
            itemTotalPaise: $itemTotalPaise,
            mrpTotalPaise: $mrpTotalPaise,
            couponDiscountPaise: $discount,
            deliveryFeePaise: $delivery,
            smallCartFeePaise: $smallCart,
            handlingFeePaise: $handling,
            toPayPaise: $itemTotalPaise - $discount + $delivery + $smallCart + $handling,
            savingPaise: $mrpTotalPaise - $itemTotalPaise + $discount,
            freeDeliveryMissingPaise: $fees->freeFromPaise === null ? null : max(0, $fees->freeFromPaise - $itemTotalPaise),
            smallCartMissingPaise: $isSmall ? $fees->smallCart['below_paise'] - $itemTotalPaise : 0,
        );
    }

    private static function deliveryFee(int $itemTotalPaise, FeeTable $fees): int
    {
        if ($fees->freeFromPaise !== null && $itemTotalPaise >= $fees->freeFromPaise) {
            return 0;
        }
        $fee = 0;
        foreach ($fees->deliverySteps as $step) {
            if ($step['from_paise'] <= $itemTotalPaise) {
                $fee = $step['fee_paise'];
            }
        }

        return $fee;
    }
}
