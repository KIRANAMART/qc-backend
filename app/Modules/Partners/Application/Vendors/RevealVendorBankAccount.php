<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Partners\Domain\Models\Vendor;

/** The "Show" link on the account number: the full number, with an audit entry for each time. */
final class RevealVendorBankAccount
{
    public function __construct(private readonly VendorAudit $audit) {}

    public function __invoke(Vendor $vendor): ?string
    {
        $this->audit->record('bank_account_shown', $vendor);

        return $vendor->bank_account_number;
    }
}
