<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Quotes;

use App\Modules\Stores\Contracts\Serviceability\Serviceability;
use InvalidArgumentException;

/** A cart that needs a bill. */
final readonly class CartToQuote
{
    /**
     * @param  list<CartItem>  $items  each pack size of a seller once
     * @param  Serviceability  $place  where it goes to; without an address that of the main store
     * @param  bool  $addressKnown  false = the place is only the main store, so nothing can be ordered yet
     * @param  string|null  $couponCode  as the cart keeps it; small letters and spaces are fine
     * @param  string|null  $customerId  null = a guest, whose own coupon limit is checked after login
     * @param  FeeTable|null  $seenFees  the fees of the bill the customer saw last; null = don't compare fees
     */
    public function __construct(
        public array $items,
        public Serviceability $place,
        public bool $addressKnown,
        public ?string $couponCode = null,
        public ?string $customerId = null,
        public ?FeeTable $seenFees = null,
    ) {
        if (count(array_unique(array_map(fn (CartItem $item): string => $item->key(), $items))) !== count($items)) {
            throw new InvalidArgumentException('The same item is in the cart twice.');
        }
    }

    /** Does the customer want to know what changed since the last bill? */
    public function wasSeen(): bool
    {
        return $this->seenFees !== null || array_any($this->items, fn (CartItem $item): bool => $item->seenPricePaise !== null);
    }
}
