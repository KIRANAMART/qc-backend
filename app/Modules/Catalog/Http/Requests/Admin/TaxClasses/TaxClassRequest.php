<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Requests\Admin\TaxClasses;

use App\Modules\Catalog\Application\TaxClasses\GstRates;
use App\Modules\Catalog\Application\TaxClasses\TaxClassData;
use App\Modules\Catalog\Domain\Models\TaxClass;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use Closure;

/** Shared rules of create and update (one panel in the admin web, CAT-W1). */
abstract class TaxClassRequest extends CatalogChangeRequest
{
    protected function prepareForValidation(): void
    {
        $this->squish('name', 'note');

        // HSN codes are printed with spaces: 2202 10.
        if (is_string($this->input('hsn_code'))) {
            $this->merge(['hsn_code' => (string) preg_replace('/\s+/', '', $this->input('hsn_code'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Unique, ignoring case.
            'name' => ['bail', 'required', 'string', 'min:2', 'max:60', 'regex:'.self::NAME],
            // 4, 6 or 8 digits; spaces are removed. Unique together with the rate.
            'hsn_code' => ['bail', 'required', 'string', 'regex:/\A(?:\d{4}|\d{6}|\d{8})\z/'],
            // Percent, one of meta.gst_rates of the list. Prices include it.
            'gst_rate' => ['bail', 'required', 'numeric', $this->knownRate(...)],
            'note' => ['present', 'nullable', 'string', 'max:120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.*' => 'Enter 2 to 60 letters.',
            'hsn_code.*' => 'Use 4, 6 or 8 digits.',
            'gst_rate.*' => 'Pick a rate.',
            'note.*' => 'Use up to 120 letters.',
        ];
    }

    public function taxClassData(): TaxClassData
    {
        $note = $this->validated('note');

        return new TaxClassData(
            name: (string) $this->validated('name'),
            hsnCode: (string) $this->validated('hsn_code'),
            gstRate: (float) $this->validated('gst_rate'),
            note: is_string($note) && $note !== '' ? $note : null,
        );
    }

    /** A rate the government dropped stays valid on a class that has it, so its name can still be changed. */
    private function knownRate(string $attribute, mixed $value, Closure $fail): void
    {
        $saved = $this->route('tax_class');
        $rates = $saved instanceof TaxClass ? [...GstRates::allowed(), $saved->gst_rate] : GstRates::allowed();

        if (! in_array((float) $value, $rates, true)) {
            $fail('Pick a rate.');
        }
    }
}
