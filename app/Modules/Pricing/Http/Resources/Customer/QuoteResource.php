<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Customer;

use App\Modules\Pricing\Contracts\Quotes\HeldQuote;
use App\Modules\Pricing\Contracts\Quotes\PriceQuote;
use App\Modules\Pricing\Contracts\Quotes\QuoteLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The bill of a cart. All amounts are paise with GST.
 *
 * @property PriceQuote $resource
 */
final class QuoteResource extends JsonResource
{
    public function __construct(PriceQuote $quote, private readonly ?HeldQuote $held = null, private readonly ?string $storeName = null)
    {
        parent::__construct($quote);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $quote = $this->resource;

        return [
            /** @var list<QuoteLineResource> In the order of the cart. */
            'lines' => array_map(fn (QuoteLine $line): QuoteLineResource => new QuoteLineResource($line), $quote->lines),
            'bill' => new BillResource($quote->bill),
            /** @var QuotedCouponResource|null Null without a code. */
            'coupon' => $quote->coupon === null ? null : new QuotedCouponResource($quote->coupon),
            // The rules behind the fees, for "About the fees". Send it back as seen_fees.
            'fees' => new FeeTableResource($quote->fees),
            /** @var QuoteChangesResource|null Null when the cart did not send what the customer saw. */
            'changes' => $quote->changes === null ? null : new QuoteChangesResource($quote->changes),
            // The address is known, and every item can be sold now in this quantity.
            'can_order' => $quote->canOrder,
            /** @var string|null For "Fees for Indiranagar". Null when only vendors deliver there, and for a bill that is read again. */
            'store_name' => $this->storeName,
            /** @var array{id: string, expires_at: string}|null Only with keep_prices. The checkout charges this bill until then. */
            'kept' => $this->held === null ? null : ['id' => $this->held->id, 'expires_at' => $this->held->expiresAt->format(DATE_ATOM)],
        ];
    }
}
