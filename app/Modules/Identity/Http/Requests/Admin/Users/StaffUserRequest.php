<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Users;

use App\Modules\Identity\Application\Auth\StaffIdentifier;
use App\Modules\Identity\Application\Users\StaffUserData;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared rules of create and update (one form in the admin web, IAM-W2).
 * Email and mobile are unique across staff users; the mobile is a 10-digit Indian number.
 */
abstract class StaffUserRequest extends FormRequest
{
    abstract protected function ignoreId(): ?string;

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }

        $phone = $this->input('phone');
        if (is_string($phone) && trim($phone) !== '') {
            $this->merge(['phone' => StaffIdentifier::normalisePhone($phone) ?? $phone]);
        } elseif ($phone === '') {
            $this->merge(['phone' => null]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:191', Rule::unique(StaffUser::class, 'email')->ignore($this->ignoreId())],
            // 10-digit mobile number, optional. Sent back as +91XXXXXXXXXX.
            'phone' => ['nullable', 'string', 'regex:/\A\+91[6-9]\d{9}\z/', Rule::unique(StaffUser::class, 'phone')->ignore($this->ignoreId())],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['phone.regex' => 'Enter a valid 10-digit mobile number.'];
    }

    public function staffUserData(): StaffUserData
    {
        $phone = $this->validated('phone');

        return new StaffUserData(
            name: trim((string) $this->validated('name')),
            email: (string) $this->validated('email'),
            phone: is_string($phone) ? $phone : null,
        );
    }
}
