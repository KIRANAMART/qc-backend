<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Customer;

use App\Modules\Pricing\Contracts\Quotes\CartItem;
use App\Modules\Pricing\Contracts\Quotes\FeeTable;
use App\Modules\Pricing\Http\Requests\PricingRequest;
use Illuminate\Validation\Validator;

final class QuoteCartRequest extends PricingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $amount = ['integer', 'min:0', 'max:100000000'];

        return [
            // Each pack size of a seller once.
            'items' => ['present', 'list', 'max:'.config('pricing.quotes.max_items')],
            'items.*' => ['array'],
            'items.*.pack_size_id' => ['required', 'ulid'],
            // As in the shop: null = we sell it ourselves.
            'items.*.listing_id' => ['nullable', 'ulid'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.config('pricing.quotes.max_quantity')],
            // Price of one piece that the customer saw last, to hear what changed.
            'items.*.seen_price_paise' => $this->moneyRule('nullable'),
            // Small letters and spaces are fine.
            'coupon_code' => ['nullable', 'string', 'max:60'],
            // "fees" of the bill the customer saw last, to hear what changed.
            'seen_fees' => ['nullable', 'array'],
            'seen_fees.delivery_steps' => ['required_with:seen_fees', 'list', 'min:1', 'max:5'],
            'seen_fees.delivery_steps.*.from_paise' => ['required_with:seen_fees', ...$amount],
            'seen_fees.delivery_steps.*.fee_paise' => ['required_with:seen_fees', ...$amount],
            'seen_fees.free_from_paise' => ['nullable', ...$amount],
            'seen_fees.small_cart' => ['nullable', 'array'],
            'seen_fees.small_cart.below_paise' => ['required_with:seen_fees.small_cart', ...$amount],
            'seen_fees.small_cart.fee_paise' => ['required_with:seen_fees.small_cart', ...$amount],
            'seen_fees.handling_paise' => ['required_with:seen_fees', ...$amount],
            // True at the start of the checkout: keeps these prices for 10 minutes.
            'keep_prices' => ['boolean'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $seen = [];
            foreach ($this->items() as $i => $item) {
                if (isset($seen[$item->key()])) {
                    $validator->errors()->add("items.{$i}.pack_size_id", 'This item is in the cart twice. Send it once with the whole quantity.');
                }
                $seen[$item->key()] = true;
            }
        }];
    }

    /** @return list<CartItem> */
    public function items(): array
    {
        return array_values(array_map(fn (array $item): CartItem => new CartItem(
            strtolower((string) $item['pack_size_id']),
            isset($item['listing_id']) ? strtolower((string) $item['listing_id']) : null,
            (int) $item['quantity'],
            isset($item['seen_price_paise']) ? (int) $item['seen_price_paise'] : null,
        ), (array) $this->input('items')));
    }

    public function couponCode(): ?string
    {
        return $this->text('coupon_code');
    }

    public function seenFees(): ?FeeTable
    {
        $fees = $this->validated('seen_fees');
        if (! is_array($fees)) {
            return null;
        }
        $steps = array_map(fn (array $step): array => ['from_paise' => (int) $step['from_paise'], 'fee_paise' => (int) $step['fee_paise']], array_values($fees['delivery_steps']));
        assert($steps !== []);

        return new FeeTable(
            $steps,
            isset($fees['free_from_paise']) ? (int) $fees['free_from_paise'] : null,
            isset($fees['small_cart']) ? ['below_paise' => (int) $fees['small_cart']['below_paise'], 'fee_paise' => (int) $fees['small_cart']['fee_paise']] : null,
            (int) $fees['handling_paise'],
        );
    }

    public function keepsPrices(): bool
    {
        return $this->boolean('keep_prices');
    }
}
