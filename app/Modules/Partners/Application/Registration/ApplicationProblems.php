<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Registration;

use App\Modules\Partners\Domain\Enums\ChangeItem;
use App\Modules\Partners\Domain\Enums\DocumentType;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Support\OpeningHours\OpeningCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * The one place with the rules for a complete application: used by "Save and continue", by submit and to
 * find the next step. Format and date checks only; staff compare the numbers with the files. Drafts may
 * hold anything, the requests only limit types and lengths.
 */
final class ApplicationProblems
{
    /**
     * @param  list<ChangeItem>  $items
     * @return array<string, string> field => message; a missing file has the document type as its field
     */
    public function of(VendorApplication $application, array $items): array
    {
        $required = $application->requiredDocuments();
        $items = array_values(array_filter($items, fn (ChangeItem $item): bool => $item->document() === null || in_array($item->document(), $required, true)));
        $fields = array_merge([], ...array_map(fn (ChangeItem $item): array => $item->fields(), $items));

        $problems = array_map(fn (array $messages): string => (string) $messages[0], Validator::make(
            array_intersect_key($this->values($application), array_flip($fields)),
            array_intersect_key($this->rules(), array_flip($fields)),
            $this->messages(),
        )->errors()->toArray());

        if (in_array('shop_name', $fields, true) && ! isset($problems['shop_name']) && $this->shopNameTaken($application)) {
            $problems['shop_name'] = 'This city already has a vendor with this name.';
        }

        foreach ($items as $item) {
            $type = $item->document();
            if ($type !== null && $application->currentDocument($type) === null) {
                $problems[$type->value] = $this->missingFile($type);
            }
        }

        return $problems;
    }

    /** @return array<string, mixed> plain values, as the form would send them */
    private function values(VendorApplication $application): array
    {
        return [
            ...$application->only(['shop_name', 'legal_name', 'city_id', 'building_street', 'area', 'pincode', 'owner_name', 'owner_email',
                'gstin', 'pan', 'fssai_number', 'drug_licence_number', 'bank_account_name', 'bank_account_number', 'bank_ifsc']),
            'business_type' => $application->business_type?->value,
            'delivery_mode' => $application->delivery_mode?->value,
            'address_proof_type' => $application->address_proof_type?->value,
            'sells' => array_column($application->sells, 'value'),
            'fssai_valid_until' => $application->fssai_valid_until?->toDateString(),
            'drug_licence_valid_until' => $application->drug_licence_valid_until?->toDateString(),
        ];
    }

    /** @return array<string, list<mixed>> */
    private function rules(): array
    {
        $days = (int) config('partners.registration.licence_min_days_left');
        $licenceDate = ['required', Rule::date()->afterOrEqual(CarbonImmutable::parse(OpeningCalendar::today())->addDays($days))];

        return [
            'shop_name' => ['required', 'min:2', 'max:60'],
            'legal_name' => ['required', 'min:2', 'max:120'],
            'business_type' => ['required'],
            'city_id' => ['required'],
            'building_street' => ['required', 'max:160'],
            'area' => ['required', 'max:60'],
            'pincode' => ['required', 'regex:/\A[1-9]\d{5}\z/'],
            'sells' => ['required', 'array', 'min:1'],
            'delivery_mode' => ['required'],
            'owner_name' => ['required', 'min:2', 'max:120'],
            'owner_email' => ['required', 'email', 'max:191'],
            // State code, PAN, entity number, Z, check character.
            'gstin' => ['required', 'regex:/\A\d{2}[A-Z]{5}\d{4}[A-Z][1-9A-Z]Z[0-9A-Z]\z/'],
            'pan' => ['required', 'regex:/\A[A-Z]{5}\d{4}[A-Z]\z/'],
            'fssai_number' => ['required', 'regex:/\A\d{14}\z/'],
            'fssai_valid_until' => $licenceDate,
            'address_proof_type' => ['required'],
            'drug_licence_number' => ['required', 'min:3', 'max:50'],
            'drug_licence_valid_until' => $licenceDate,
            'bank_account_name' => ['required', 'min:2', 'max:120'],
            'bank_account_number' => ['required', 'regex:/\A\d{9,18}\z/'],
            'bank_ifsc' => ['required', 'regex:/\A[A-Z]{4}0[A-Z0-9]{6}\z/'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        $days = (int) config('partners.registration.licence_min_days_left');

        return [
            'shop_name.*' => 'Enter 2 to 60 letters.',
            'legal_name.*' => 'Enter the name on your GST certificate.',
            'business_type.*' => 'Pick a type.',
            'city_id.*' => 'Pick your city.',
            'building_street.*' => 'Enter the building and street.',
            'area.*' => 'Enter the area.',
            'pincode.*' => 'Enter 6 digits.',
            'sells.*' => 'Pick at least one.',
            'delivery_mode.*' => 'Pick one.',
            'owner_name.*' => 'Enter the owner\'s full name.',
            'owner_email.*' => 'Enter a full email, like name@example.com.',
            'gstin.*' => 'A GSTIN has 15 letters and numbers, like 29ABCDE1234F1Z5.',
            'pan.*' => 'PAN is 5 letters, 4 digits, 1 letter.',
            'fssai_number.*' => 'An FSSAI licence number has 14 digits.',
            'fssai_valid_until.required' => 'Pick a date.',
            'fssai_valid_until.*' => "Needs at least {$days} days left.",
            'address_proof_type.*' => 'Pick the type of proof.',
            'drug_licence_number.*' => 'Enter the number as printed.',
            'drug_licence_valid_until.required' => 'Pick a date.',
            'drug_licence_valid_until.*' => "Needs at least {$days} days left.",
            'bank_account_name.*' => 'Enter the name as the bank has it.',
            'bank_account_number.*' => 'Enter 9 to 18 digits.',
            'bank_ifsc.*' => 'IFSC has 11 letters and numbers. The 5th is a zero.',
        ];
    }

    private function missingFile(DocumentType $type): string
    {
        return match ($type) {
            DocumentType::GstCertificate => 'Add your GST certificate.',
            DocumentType::PanCard => 'Add your PAN card.',
            DocumentType::FssaiLicence => 'Add your FSSAI licence.',
            DocumentType::BankProof => 'Add your bank proof.',
            DocumentType::AddressProof => 'Add your address proof.',
            DocumentType::DrugLicence => 'Add your drug licence.',
        };
    }

    /** Customers see the shop name, so this tells nothing new. A GSTIN in use is told to staff only. */
    private function shopNameTaken(VendorApplication $application): bool
    {
        return $application->city_id !== null && Vendor::query()
            ->where('city_id', $application->city_id)
            ->whereRaw('lower(shop_name) = lower(?)', [(string) $application->shop_name])
            ->exists();
    }
}
