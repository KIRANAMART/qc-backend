<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Fees;

use App\Modules\Pricing\Domain\Settings\DeliveryFees;
use App\Support\Money\Rupees;
use Closure;
use Illuminate\Validation\Validator;

final class SaveDeliveryFeesRequest extends SaveFeesRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->placeRules(),
            // 1 to 5 steps. The last one that does not start above the item total counts.
            'slabs' => ['required', 'array', 'list', 'min:1', 'max:5'],
            // Item total before a coupon and fees. Whole rupees up to ₹10,000; the first is 0, each one is above the one before.
            'slabs.*.from_paise' => ['required', 'integer', 'min:0', 'max:1000000', 'multiple_of:100'],
            // With GST. Whole rupees, ₹0 to ₹200.
            'slabs.*.fee_paise' => ['required', 'integer', 'min:0', 'max:20000', 'multiple_of:100'],
            // Above the last step, up to ₹10,000. Null: never free.
            'free_from_paise' => ['present', 'nullable', 'integer', 'min:100', 'max:1000000', 'multiple_of:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'slabs.max' => 'Use up to 5 steps.',
            'slabs.*.from_paise.*' => 'Enter an amount from 0 to 10,000, whole rupees.',
            'slabs.*.fee_paise.*' => 'Enter a fee from 0 to 200, whole rupees.',
            'free_from_paise.*' => 'Enter 1 to 10,000, whole rupees, or leave it empty.',
        ];
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['slabs', 'slabs.*'])) {
                return;
            }
            $before = null;
            foreach ($this->steps() as $i => $step) {
                if ($i === 0 && $step['from_paise'] !== 0) {
                    $validator->errors()->add('slabs.0.from_paise', 'The first step starts at ₹0.');
                }
                if ($before !== null && $step['from_paise'] <= $before) {
                    $validator->errors()->add("slabs.{$i}.from_paise", 'Must be more than '.Rupees::text($before).', the step before.');
                }
                $before = $step['from_paise'];
            }
            if ($this->input('free_from_paise') !== null && ! $validator->errors()->has('free_from_paise') && $this->integer('free_from_paise') <= $before) {
                $validator->errors()->add('free_from_paise', 'Must be more than the last step.');
            }
        }];
    }

    public function fees(): DeliveryFees
    {
        $steps = $this->steps();
        assert($steps !== []);

        return new DeliveryFees($steps, $this->input('free_from_paise') === null ? null : $this->integer('free_from_paise'));
    }

    /** @return list<array{from_paise: int, fee_paise: int}> */
    private function steps(): array
    {
        return array_map(fn (mixed $step): array => ['from_paise' => (int) data_get($step, 'from_paise'), 'fee_paise' => (int) data_get($step, 'fee_paise')], array_values((array) $this->input('slabs')));
    }
}
