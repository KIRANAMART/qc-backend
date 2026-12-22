<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Partners\Domain\Models\VendorApplication;

/** The "Show" link on the account number: the full number, with an audit entry for each time. */
final class RevealBankAccount
{
    public function __construct(private readonly ApplicationAudit $audit) {}

    public function __invoke(VendorApplication $application): ?string
    {
        $this->audit->record('bank_account_shown', $application);

        return $application->bank_account_number;
    }
}
