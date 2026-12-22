<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

/** Accepted proofs of the shop address. Aadhaar is left out on purpose. */
enum AddressProofType: string
{
    case ElectricityBill = 'electricity_bill';
    case RentAgreement = 'rent_agreement';
}
