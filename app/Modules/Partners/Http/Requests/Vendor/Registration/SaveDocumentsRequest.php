<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests\Vendor\Registration;

use App\Modules\Partners\Domain\Enums\AddressProofType;
use Illuminate\Validation\Rule;

/** The numbers typed next to the files. The files themselves: POST /partners/application/uploads. */
final class SaveDocumentsRequest extends SaveStepRequest
{
    protected const CAPITALS = ['gstin', 'pan', 'fssai_number'];

    protected const TEXTS = ['drug_licence_number'];

    /** @return array<string, mixed> */
    protected function fieldRules(): array
    {
        return [
            // 15 letters and numbers.
            'gstin' => ['sometimes', 'nullable', 'string', 'max:15'],
            // Characters 3 to 12 of the GSTIN.
            'pan' => ['sometimes', 'nullable', 'string', 'max:10'],
            // 14 digits. Only when they sell food.
            'fssai_number' => ['sometimes', 'nullable', 'string', 'max:14'],
            'fssai_valid_until' => ['sometimes', 'nullable', Rule::date()->format('Y-m-d')],
            'address_proof_type' => ['sometimes', 'nullable', Rule::enum(AddressProofType::class)],
            // As printed. Only when they sell basic medicines.
            'drug_licence_number' => ['sometimes', 'nullable', 'string', 'max:50'],
            'drug_licence_valid_until' => ['sometimes', 'nullable', Rule::date()->format('Y-m-d')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'gstin.*' => 'A GSTIN has 15 letters and numbers, like 29ABCDE1234F1Z5.',
            'pan.*' => 'PAN is 5 letters, 4 digits, 1 letter.',
            'fssai_number.*' => 'An FSSAI licence number has 14 digits.',
            'fssai_valid_until.*' => 'Pick a date.',
            'address_proof_type.*' => 'Pick the type of proof.',
            'drug_licence_number.*' => 'Enter the number as printed.',
            'drug_licence_valid_until.*' => 'Pick a date.',
        ];
    }
}
