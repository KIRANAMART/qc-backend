<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Quotes;

use App\Modules\Pricing\Contracts\Quotes\Bill;
use App\Modules\Pricing\Contracts\Quotes\FeeTable;
use App\Modules\Pricing\Contracts\Quotes\LineStatus;
use App\Modules\Pricing\Contracts\Quotes\PriceQuote;
use App\Modules\Pricing\Contracts\Quotes\QuotedCoupon;
use App\Modules\Pricing\Contracts\Quotes\QuoteLine;

/**
 * A bill as plain values for the cache, which refuses objects (config/cache.php, serializable_classes). Only bills that can be
 * ordered are stored. What changed before the checkout and a coupon that does not work are left out: they don't belong to the
 * price that is kept.
 */
final class StoredQuote
{
    /** @return array<string, mixed> */
    public static function toArray(PriceQuote $quote): array
    {
        return [
            'lines' => array_map(fn (QuoteLine $line): array => [...get_object_vars($line), 'status' => $line->status->value], $quote->lines),
            'bill' => get_object_vars($quote->bill),
            'coupon_code' => $quote->coupon?->problem === null ? $quote->coupon?->code : null,
            'fees' => $quote->fees->toArray(),
            'fees_gst_percent' => $quote->feesGstPercent,
            'store_id' => $quote->storeId,
            'city_id' => $quote->cityId,
        ];
    }

    /** @param  array<string, mixed>  $values */
    public static function fromArray(array $values): PriceQuote
    {
        $bill = new Bill(...$values['bill']);

        return new PriceQuote(
            lines: array_map(fn (array $line): QuoteLine => new QuoteLine(...[...$line, 'status' => LineStatus::from($line['status'])]), $values['lines']),
            bill: $bill,
            coupon: $values['coupon_code'] === null ? null : new QuotedCoupon($values['coupon_code'], $bill->couponDiscountPaise, null),
            fees: FeeTable::fromArray($values['fees']),
            feesGstPercent: $values['fees_gst_percent'],
            storeId: $values['store_id'],
            cityId: $values['city_id'],
            canOrder: true,
        );
    }
}
