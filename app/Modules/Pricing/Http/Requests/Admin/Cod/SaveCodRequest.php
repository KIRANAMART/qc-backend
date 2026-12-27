<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin\Cod;

use App\Modules\Pricing\Http\Requests\Admin\Settings\SettingRequest;

final class SaveCodRequest extends SettingRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            // The most to pay in cash: the whole bill, with fees and after a coupon. Whole rupees, ₹100 to ₹50,000. Send it also when cash is off.
            'max_order_paise' => ['required', 'integer', 'min:10000', 'max:5000000', 'multiple_of:100'],
            ...$this->changeRules(0),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['max_order_paise.*' => 'Enter 100 to 50,000, whole rupees.'];
    }
}
