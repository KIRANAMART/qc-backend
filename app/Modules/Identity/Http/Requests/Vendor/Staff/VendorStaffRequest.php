<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Vendor\Staff;

use App\Modules\Identity\Application\Auth\IndianMobile;
use App\Modules\Identity\Application\VendorStaff\VendorStaffData;
use App\Modules\Identity\Domain\Enums\VendorRole;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared rules of add and edit staff (one form in the vendor portal, IAM-W6). The mobile number is the
 * login id and unique across all vendor users; email is optional. Role: manager or packer.
 * There is no vendor_id field: the vendor always comes from the signed-in owner.
 */
abstract class VendorStaffRequest extends FormRequest
{
    abstract protected function ignoreId(): ?string;

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        if (is_string($email)) {
            $this->merge(['email' => trim($email) === '' ? null : mb_strtolower(trim($email))]);
        }

        $phone = $this->input('phone');
        if (is_string($phone) && trim($phone) !== '') {
            $this->merge(['phone' => IndianMobile::normalise($phone) ?? $phone]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            // 10-digit mobile number. Sent back as +91XXXXXXXXXX.
            'phone' => ['required', 'string', 'regex:/\A\+91[6-9]\d{9}\z/', Rule::unique(VendorUser::class, 'phone')->ignore($this->ignoreId())],
            'email' => ['nullable', 'email', 'max:191', Rule::unique(VendorUser::class, 'email')->ignore($this->ignoreId())],
            'role' => ['required', Rule::enum(VendorRole::class)->only(VendorRole::assignable())],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid 10-digit mobile number.',
            'phone.unique' => 'This mobile number already has a vendor portal login.',
            'role.enum' => 'Choose manager or packer.',
        ];
    }

    public function staffData(): VendorStaffData
    {
        $email = $this->validated('email');

        return new VendorStaffData(
            name: trim((string) $this->validated('name')),
            phone: (string) $this->validated('phone'),
            email: is_string($email) ? $email : null,
            role: VendorRole::from((string) $this->validated('role')),
        );
    }
}
