<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Customer\Auth;

use App\Modules\Identity\Domain\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateProfileRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        /** @var Customer $customer */
        $customer = $this->user('customer');

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            // Optional. A new email must be confirmed by its link before email login works.
            'email' => ['sometimes', 'nullable', 'string', 'email', 'max:191', Rule::unique(Customer::class, 'email')->ignore($customer->id)],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($email = $this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($email))]);
        }
    }
}
