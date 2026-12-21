<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\Stores;

use App\Modules\Stores\Application\Stores\StoreData;
use App\Modules\Stores\Domain\Enums\StoreType;
use App\Modules\Stores\Domain\GeoPoint;
use App\Support\Phone\IndianMobile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Shared rules of create and update (one form in the admin web, STR-W2). */
abstract class StoreRequest extends FormRequest
{
    private const TEXT_FIELDS = ['name', 'franchise_partner', 'building_street', 'area', 'pincode', 'landmark', 'contact_name', 'contact_email'];

    protected function prepareForValidation(): void
    {
        $clean = [];
        foreach (self::TEXT_FIELDS as $field) {
            if (is_string($this->input($field))) {
                $text = Str::squish($this->input($field));
                $clean[$field] = $text === '' ? null : $text;
            }
        }

        if (isset($clean['contact_email'])) {
            $clean['contact_email'] = mb_strtolower($clean['contact_email']);
        }

        if (is_string($this->input('contact_phone'))) {
            $clean['contact_phone'] = IndianMobile::normalise($this->input('contact_phone')) ?? $this->input('contact_phone');
        }

        // Switching the form back to Company drops a partner that was already typed.
        if ($this->input('type') === StoreType::Company->value && $this->has('franchise_partner')) {
            $clean['franchise_partner'] = null;
        }

        $this->merge($clean);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Letters, digits, spaces and . - ' & ( ), with at least one letter. Unique in the city, ignoring case.
            'name' => ['required', 'string', 'min:2', 'max:60', 'regex:/\A(?=.*\p{L})[\p{L}\p{N}][\p{L}\p{M}\p{N} .\-\'&()]*\z/u'],
            'type' => ['required', Rule::enum(StoreType::class)],
            // Legal name. Required for franchise, ignored for company.
            'franchise_partner' => ['present', 'nullable', 'required_if:type,franchise', 'string', 'min:2', 'max:120'],
            'building_street' => ['required', 'string', 'min:5', 'max:160'],
            'area' => ['required', 'string', 'min:2', 'max:60'],
            'pincode' => ['required', 'string', 'regex:/\A[1-9]\d{5}\z/'],
            'landmark' => ['present', 'nullable', 'string', 'max:80'],
            // Rider pickup door, within 50 km of the city centre. Saved with 6 decimals.
            'latitude' => ['required', 'numeric', 'between:6,38'],
            'longitude' => ['required', 'numeric', 'between:68,98'],
            'contact_name' => ['required', 'string', 'min:2', 'max:120'],
            // 10-digit mobile number. Sent back as +91XXXXXXXXXX.
            'contact_phone' => ['required', 'string', 'regex:/\A\+91[6-9]\d{9}\z/'],
            'contact_email' => ['present', 'nullable', 'email', 'max:191'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.*' => 'Enter 2 to 60 letters.',
            'type.*' => 'Pick Company or Franchise.',
            'franchise_partner.*' => 'Enter the legal name of the partner.',
            'building_street.*' => 'Enter the building and street.',
            'area.*' => 'Enter the area.',
            'pincode.*' => 'Use 6 digits.',
            'landmark.*' => 'Use up to 80 letters.',
            'latitude.*' => 'Enter a point inside India (latitude 6 to 38).',
            'longitude.*' => 'Enter a point inside India (longitude 68 to 98).',
            'contact_name.*' => 'Enter a name.',
            'contact_phone.*' => 'Enter a 10 digit mobile.',
            'contact_email.*' => 'Enter a valid email address.',
        ];
    }

    public function storeData(): StoreData
    {
        return new StoreData(
            name: (string) $this->validated('name'),
            type: StoreType::from((string) $this->validated('type')),
            franchisePartner: $this->optional('franchise_partner'),
            buildingStreet: (string) $this->validated('building_street'),
            area: (string) $this->validated('area'),
            pincode: (string) $this->validated('pincode'),
            landmark: $this->optional('landmark'),
            location: new GeoPoint((float) $this->validated('latitude'), (float) $this->validated('longitude')),
            contactName: (string) $this->validated('contact_name'),
            contactPhone: (string) $this->validated('contact_phone'),
            contactEmail: $this->optional('contact_email'),
        );
    }

    private function optional(string $field): ?string
    {
        $value = $this->validated($field);

        return is_string($value) ? $value : null;
    }
}
