<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Vendors;

use App\Modules\Partners\Application\Vendors\RevealVendorBankAccount;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Http\Resources\BankAccountResource;

/**
 * @tags Vendors
 */
final class RevealVendorBankAccountController
{
    /**
     * Show the full bank account number of a vendor.
     *
     * Each call is written to the audit log. Needs permission partners.onboarding.approve; 404 outside your scope.
     */
    public function __invoke(Vendor $vendor, RevealVendorBankAccount $reveal): BankAccountResource
    {
        return new BankAccountResource(['account_number' => $reveal($vendor)]);
    }
}
