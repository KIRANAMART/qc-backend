<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Stores\Contracts\Cities\CitySummary;

/** Everything the review page shows. */
final readonly class ApplicationDetail
{
    /** @param  array{pan_matches_gstin: bool|null, gstin_state_matches_city: bool|null, tax_ids_unused: bool, bank_name_matches_legal_name: bool|null}  $checks */
    public function __construct(
        public VendorApplication $application,
        public ?CitySummary $city,
        public array $checks,
        /** May decide: sees full tax and contact details. Everyone else gets them masked. */
        public bool $canDecide,
    ) {}
}
