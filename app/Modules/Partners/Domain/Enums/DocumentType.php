<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

use App\Modules\Partners\Contracts\ProductGroup;

/** The KYC files of an application, in the order staff check them. */
enum DocumentType: string
{
    case GstCertificate = 'gst_certificate';
    case PanCard = 'pan_card';
    case FssaiLicence = 'fssai_licence';
    case BankProof = 'bank_proof';
    case AddressProof = 'address_proof';
    case DrugLicence = 'drug_licence';

    /**
     * The one place that says which files a business must send. Approve needs all of them marked OK.
     * The GST certificate is always needed: a default that is still to be confirmed (docs/vendor-applications.md).
     *
     * @param  list<ProductGroup>  $sells
     * @return list<self>
     */
    public static function requiredFor(array $sells): array
    {
        $food = array_filter($sells, fn (ProductGroup $group): bool => $group->isFood()) !== [];
        $medicines = in_array(ProductGroup::BasicMedicines, $sells, true);

        return array_values(array_filter(self::cases(), fn (self $type): bool => match ($type) {
            self::FssaiLicence => $food,
            self::DrugLicence => $medicines,
            default => true,
        }));
    }
}
