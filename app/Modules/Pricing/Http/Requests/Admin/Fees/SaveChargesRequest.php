<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Fees;

use App\Modules\Pricing\Domain\Settings\ExtraCharges;

final class SaveChargesRequest extends SaveFeesRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->placeRules(),
            // Send the amounts also when a fee is off: they are kept for later.
            'small_cart_on' => ['required', 'boolean'],
            // Item totals below this pay the fee, before a coupon. Whole rupees, ₹1 to ₹1,000.
            'small_cart_below_paise' => ['required', 'integer', 'min:100', 'max:100000', 'multiple_of:100'],
            // With GST. Whole rupees, ₹1 to ₹200.
            'small_cart_fee_paise' => ['required', 'integer', 'min:100', 'max:20000', 'multiple_of:100'],
            'handling_on' => ['required', 'boolean'],
            // With GST. Whole rupees, ₹1 to ₹50.
            'handling_fee_paise' => ['required', 'integer', 'min:100', 'max:5000', 'multiple_of:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'small_cart_below_paise.*' => 'Enter 1 to 1,000, whole rupees.',
            'small_cart_fee_paise.*' => 'Enter 1 to 200, whole rupees.',
            'handling_fee_paise.*' => 'Enter 1 to 50, whole rupees.',
        ];
    }

    public function fees(): ExtraCharges
    {
        return new ExtraCharges($this->boolean('small_cart_on'), $this->integer('small_cart_below_paise'), $this->integer('small_cart_fee_paise'), $this->boolean('handling_on'), $this->integer('handling_fee_paise'));
    }
}
