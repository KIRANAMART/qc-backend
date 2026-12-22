<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Stores\Contracts\Cities\CitySummary;
use Illuminate\Support\Str;

/** The "Automatic checks" card. They only help staff to look closer; just a used GSTIN or PAN blocks Approve. */
final class ApplicationChecks
{
    public function __construct(private readonly TaxIdUse $taxIds) {}

    /** @return array{pan_matches_gstin: bool|null, gstin_state_matches_city: bool|null, tax_ids_unused: bool, bank_name_matches_legal_name: bool|null} null = can't be checked, a value is missing */
    public function __invoke(VendorApplication $application, ?CitySummary $city): array
    {
        $gstin = $application->gstin;

        return [
            // A GSTIN is state code (2) + PAN (10) + 3 more characters.
            'pan_matches_gstin' => $gstin === null || $application->pan === null ? null : substr($gstin, 2, 10) === $application->pan,
            'gstin_state_matches_city' => $gstin === null || $city === null ? null : substr($gstin, 0, 2) === $city->gstStateCode,
            'tax_ids_unused' => ! $this->taxIds->byAnotherVendor($application),
            'bank_name_matches_legal_name' => $application->bank_account_name === null || $application->legal_name === null
                ? null
                : self::plain($application->bank_account_name) === self::plain($application->legal_name),
        ];
    }

    /** Capitals, dots and double spaces don't make a different name. */
    private static function plain(string $name): string
    {
        return Str::squish((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($name)));
    }
}
