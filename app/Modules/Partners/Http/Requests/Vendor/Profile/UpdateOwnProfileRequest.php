<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Vendor\Profile;

use App\Modules\Partners\Application\Profile\OwnProfileData;
use App\Modules\Partners\Http\Requests\CleansShopDetails;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateOwnProfileRequest extends FormRequest
{
    use CleansShopDetails;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Customers see it at once. Unique in the city, ignoring case.
            'shop_name' => ['required', 'string', 'min:2', 'max:60'],
            // 10 digits, mobile or landline with area code. Sent back as +91XXXXXXXXXX.
            'contact_phone' => ['required', 'string', 'regex:/\A\+91[1-9]\d{9}\z/'],
            // Not used for sign-in.
            'contact_email' => ['required', 'string', 'email', 'max:191'],
            // The version you loaded; 409 VENDOR_VERSION_CONFLICT when someone changed the vendor since.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'shop_name.*' => 'Enter 2 to 60 letters.',
            'contact_phone.*' => 'Enter a 10 digit number.',
            'contact_email.*' => 'Enter a full email, like name@example.com.',
        ];
    }

    public function profile(): OwnProfileData
    {
        return new OwnProfileData(
            shopName: (string) $this->validated('shop_name'),
            contactPhone: (string) $this->validated('contact_phone'),
            contactEmail: (string) $this->validated('contact_email'),
        );
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
