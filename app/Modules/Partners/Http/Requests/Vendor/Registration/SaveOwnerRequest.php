<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Vendor\Registration;

/** The mobile is the one confirmed with a code, so it is not in here. */
final class SaveOwnerRequest extends SaveStepRequest
{
    protected const TEXTS = ['owner_name'];

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if (is_string($this->input('owner_email'))) {
            $email = mb_strtolower(trim($this->input('owner_email')));
            $this->merge(['owner_email' => $email === '' ? null : $email]);
        }
    }

    /** @return array<string, mixed> */
    protected function fieldRules(): array
    {
        return [
            // As on the PAN card.
            'owner_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            // Status messages go here and by SMS.
            'owner_email' => ['sometimes', 'nullable', 'string', 'max:191'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['owner_name.*' => 'Use up to 120 letters.', 'owner_email.*' => 'Enter a full email, like name@example.com.'];
    }
}
