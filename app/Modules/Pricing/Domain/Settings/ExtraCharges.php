<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Settings;

/** Small cart fee and handling fee. A fee that is off keeps its amounts for later. */
final readonly class ExtraCharges
{
    public function __construct(
        public bool $smallCartOn,
        /** Item totals below this pay the fee; exactly this does not. */
        public int $smallCartBelowPaise,
        public int $smallCartFeePaise,
        public bool $handlingOn,
        public int $handlingFeePaise,
    ) {}

    /** @param  array{small_cart_on: bool, small_cart_below_paise: int, small_cart_fee_paise: int, handling_on: bool, handling_fee_paise: int}  $values */
    public static function fromArray(array $values): self
    {
        return new self($values['small_cart_on'], $values['small_cart_below_paise'], $values['small_cart_fee_paise'], $values['handling_on'], $values['handling_fee_paise']);
    }

    /** @return array{small_cart_on: bool, small_cart_below_paise: int, small_cart_fee_paise: int, handling_on: bool, handling_fee_paise: int} */
    public function toArray(): array
    {
        return [
            'small_cart_on' => $this->smallCartOn, 'small_cart_below_paise' => $this->smallCartBelowPaise, 'small_cart_fee_paise' => $this->smallCartFeePaise,
            'handling_on' => $this->handlingOn, 'handling_fee_paise' => $this->handlingFeePaise,
        ];
    }
}
