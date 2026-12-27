<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Quotes;

/** The bill of a cart with everything behind it. */
final readonly class PriceQuote
{
    /**
     * @param  list<QuoteLine>  $lines  in the order of the cart
     * @param  string|null  $storeId  our store that delivers; null = only vendors, or nobody
     * @param  int  $feesGstPercent  GST that is inside every fee, for the invoice
     * @param  QuoteChanges|null  $changes  null when the cart did not say what the customer saw
     * @param  bool  $canOrder  the address is known, and every item can be sold now in this quantity
     */
    public function __construct(
        public array $lines,
        public Bill $bill,
        public ?QuotedCoupon $coupon,
        public FeeTable $fees,
        public int $feesGstPercent,
        public ?string $storeId,
        public ?string $cityId,
        public bool $canOrder,
        public ?QuoteChanges $changes = null,
    ) {}
}
