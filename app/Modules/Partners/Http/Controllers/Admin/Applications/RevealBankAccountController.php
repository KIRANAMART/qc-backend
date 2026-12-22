<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Applications;

use App\Modules\Partners\Application\Applications\RevealBankAccount;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Http\Resources\BankAccountResource;

/**
 * @tags Vendor applications
 */
final class RevealBankAccountController
{
    /**
     * Show the full bank account number.
     *
     * A POST, because each call is written to the audit log. Needs permission partners.onboarding.approve.
     */
    public function __invoke(VendorApplication $vendorApplication, RevealBankAccount $reveal): BankAccountResource
    {
        return new BankAccountResource(['account_number' => $reveal($vendorApplication)]);
    }
}
