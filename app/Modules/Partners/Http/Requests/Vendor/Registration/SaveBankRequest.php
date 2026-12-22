<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Vendor\Registration;

final class SaveBankRequest extends SaveStepRequest
{
    protected const CAPITALS = ['bank_account_number', 'bank_account_number_confirmation', 'bank_ifsc'];

    protected const TEXTS = ['bank_account_name'];

    /** @return array<string, mixed> */
    protected function fieldRules(): array
    {
        return [
            // As the bank has it.
            'bank_account_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            // 9 to 18 digits. Leave it out to keep the saved number, which is only shown masked.
            'bank_account_number' => ['sometimes', 'nullable', 'string', 'max:18'],
            // The number typed again. Needed whenever bank_account_number is sent, also with complete = false.
            'bank_account_number_confirmation' => ['required_with:bank_account_number', 'nullable', 'string', 'same:bank_account_number'],
            // 11 characters, the 5th is a zero.
            'bank_ifsc' => ['sometimes', 'nullable', 'string', 'max:11'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'bank_account_name.*' => 'Use up to 120 letters.',
            'bank_account_number.*' => 'Enter 9 to 18 digits.',
            'bank_account_number_confirmation.*' => 'The two numbers don\'t match.',
            'bank_ifsc.*' => 'IFSC has 11 letters and numbers. The 5th is a zero.',
        ];
    }

    /** @return array<string, mixed> */
    public function values(): array
    {
        return array_diff_key(parent::values(), ['bank_account_number_confirmation' => true]);
    }
}
