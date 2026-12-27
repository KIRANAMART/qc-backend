<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Quotes;

/**
 * The fees of a place, for "About the fees". The cart keeps it with toArray(), to tell the customer when a fee changed. All of
 * them depend on the item total before the coupon.
 */
final readonly class FeeTable
{
    /**
     * @param  non-empty-list<array{from_paise: int, fee_paise: int}>  $deliverySteps  the first starts at 0, the last one not above the item total counts
     * @param  int|null  $freeFromPaise  null = never free
     * @param  array{below_paise: int, fee_paise: int}|null  $smallCart  null = no such fee here
     * @param  int  $handlingPaise  0 = no such fee here
     */
    public function __construct(
        public array $deliverySteps,
        public ?int $freeFromPaise,
        public ?array $smallCart,
        public int $handlingPaise,
    ) {}

    /** @param  array{delivery_steps: non-empty-list<array{from_paise: int, fee_paise: int}>, free_from_paise: int|null, small_cart: array{below_paise: int, fee_paise: int}|null, handling_paise: int}  $values */
    public static function fromArray(array $values): self
    {
        return new self($values['delivery_steps'], $values['free_from_paise'], $values['small_cart'], $values['handling_paise']);
    }

    /** @return array{delivery_steps: non-empty-list<array{from_paise: int, fee_paise: int}>, free_from_paise: int|null, small_cart: array{below_paise: int, fee_paise: int}|null, handling_paise: int} */
    public function toArray(): array
    {
        return ['delivery_steps' => $this->deliverySteps, 'free_from_paise' => $this->freeFromPaise, 'small_cart' => $this->smallCart, 'handling_paise' => $this->handlingPaise];
    }
}
