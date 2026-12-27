<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Quotes;

use App\Modules\Catalog\Contracts\Listings\FindsOffers;
use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Pricing\Application\Coupons\Shop\CheckCoupon;
use App\Modules\Pricing\Application\Coupons\Shop\CouponAnswer;
use App\Modules\Pricing\Application\Fees\FeesThere;
use App\Modules\Pricing\Application\Fees\FindFees;
use App\Modules\Pricing\Contracts\Quotes\Bill;
use App\Modules\Pricing\Contracts\Quotes\CartItem;
use App\Modules\Pricing\Contracts\Quotes\CartToQuote;
use App\Modules\Pricing\Contracts\Quotes\FeeTable;
use App\Modules\Pricing\Contracts\Quotes\LineStatus;
use App\Modules\Pricing\Contracts\Quotes\PriceQuote;
use App\Modules\Pricing\Contracts\Quotes\QuoteChanges;
use App\Modules\Pricing\Contracts\Quotes\QuotedCoupon;
use App\Modules\Pricing\Contracts\Quotes\QuoteLine;
use App\Modules\Pricing\Contracts\Quotes\QuotePrices;
use App\Modules\Pricing\Domain\Coupons\CouponCart;
use App\Modules\Pricing\Domain\Quotes\BillCalculator;
use App\Modules\Pricing\Domain\Quotes\CompareBills;

/** Reads the prices of now and makes the bill. The arithmetic is in Domain\Quotes. */
final class WorkOutQuote implements QuotePrices
{
    public function __construct(
        private readonly FindsOffers $offers,
        private readonly FindShownMrps $mrps,
        private readonly FindFees $fees,
        private readonly CheckCoupon $coupons,
    ) {}

    public function quote(CartToQuote $cart): PriceQuote
    {
        $storeId = $cart->place->store?->id;
        $cityId = $cart->place->store->cityId ?? $cart->place->city?->id;
        $lines = $this->lines($cart);
        $itemTotal = array_sum(array_map(fn (QuoteLine $line): int => $line->totalPaise(), $lines));
        $mrpTotal = array_sum(array_map(fn (QuoteLine $line): int => $line->mrpTotalPaise(), $lines));

        $feesThere = ($this->fees)($storeId, $cityId);
        $fees = self::table($feesThere);
        $coupon = $cart->couponCode === null ? null
            : ($this->coupons)($cart->couponCode, new CouponCart($storeId, $cityId, $itemTotal), $cart->customerId);
        $bill = BillCalculator::bill($itemTotal, $mrpTotal, $coupon->savingPaise ?? 0, $fees);

        return new PriceQuote(
            lines: $lines,
            bill: $bill,
            coupon: $coupon === null ? null : new QuotedCoupon($coupon->code, $bill->couponDiscountPaise, $coupon->problem),
            fees: $fees,
            feesGstPercent: $feesThere->gstPercent,
            storeId: $storeId,
            cityId: $cityId,
            canOrder: $cart->addressKnown && $lines !== [] && array_all($lines, fn (QuoteLine $line): bool => $line->status === LineStatus::Ok),
            changes: $cart->wasSeen() ? $this->changes($cart, $lines, $bill, $coupon, $fees) : null,
        );
    }

    /** @return list<QuoteLine> */
    private function lines(CartToQuote $cart): array
    {
        $found = $this->offers->at($cart->place, array_values(array_unique(array_map(fn (CartItem $item): string => $item->packSizeId, $cart->items))));
        $chosen = array_map(fn (CartItem $item): ?Offer => array_find($found[$item->packSizeId] ?? [], fn (Offer $offer): bool => $offer->listingId === $item->listingId), $cart->items);
        $mrps = ($this->mrps)(array_values(array_filter($chosen)));

        return array_map(function (CartItem $item, ?Offer $offer) use ($mrps): QuoteLine {
            if ($offer === null) {
                return new QuoteLine($item->packSizeId, $item->listingId, $item->quantity, LineStatus::NotSoldHere);
            }

            return new QuoteLine(
                packSizeId: $item->packSizeId,
                listingId: $item->listingId,
                quantity: $item->quantity,
                status: match (true) {
                    ! $offer->inStock() => LineStatus::SoldOut,
                    $offer->stock < $item->quantity => LineStatus::NotEnough,
                    ! $offer->openNow => LineStatus::Closed,
                    default => LineStatus::Ok,
                },
                vendorId: $offer->vendorId,
                locationId: $offer->locationId,
                storeId: $offer->storeId,
                pricePaise: $offer->pricePaise,
                mrpPaise: $mrps->of($offer),
                available: $offer->stock,
            );
        }, $cart->items, $chosen);
    }

    /**
     * Works out this cart once more as the customer knew the prices. So a fee that changed because they took something out is not
     * a change, and one that changed because an item got cheaper is.
     *
     * @param  list<QuoteLine>  $lines
     */
    private function changes(CartToQuote $cart, array $lines, Bill $now, ?CouponAnswer $coupon, FeeTable $fees): QuoteChanges
    {
        $seen = [];
        $total = $mrpTotal = 0;
        foreach ($lines as $i => $line) {
            if ($line->status->isOnBill()) {
                $price = $cart->items[$i]->seenPricePaise ?? (int) $line->pricePaise;
                $seen[] = [$line, $price];
                $total += $price * $line->quantity;
                $mrpTotal += max((int) $line->mrpPaise, $price) * $line->quantity;
            }
        }
        // Why a coupon stopped working is told by its own problem. Only its minimum depends on the prices.
        $discount = $coupon?->problem === null || $coupon->problem->missingPaise !== null ? ($coupon?->coupon?->discount()->on($total) ?? 0) : 0;

        return CompareBills::changes($seen, BillCalculator::bill($total, $mrpTotal, $discount, $cart->seenFees ?? $fees), $now);
    }

    private static function table(FeesThere $fees): FeeTable
    {
        $charges = $fees->charges;

        return new FeeTable(
            deliverySteps: $fees->delivery->slabs,
            freeFromPaise: $fees->delivery->freeFromPaise,
            smallCart: $charges->smallCartOn ? ['below_paise' => $charges->smallCartBelowPaise, 'fee_paise' => $charges->smallCartFeePaise] : null,
            handlingPaise: $charges->handlingOn ? $charges->handlingFeePaise : 0,
        );
    }
}
