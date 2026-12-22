<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

/**
 * What staff can ask the vendor to change: a file together with the numbers typed next to it, or one of
 * the other typed details. The file items have the same values as DocumentType.
 */
enum ChangeItem: string
{
    case GstCertificate = 'gst_certificate';
    case PanCard = 'pan_card';
    case FssaiLicence = 'fssai_licence';
    case BankProof = 'bank_proof';
    case AddressProof = 'address_proof';
    case DrugLicence = 'drug_licence';

    case ShopName = 'shop_name';
    case LegalName = 'legal_name';
    case BusinessType = 'business_type';
    case City = 'city';
    case ShopAddress = 'shop_address';
    case Sells = 'sells';
    case DeliveryMode = 'delivery_mode';
    case OwnerName = 'owner_name';
    case OwnerEmail = 'owner_email';

    /** Null for a typed detail without a file. */
    public function document(): ?DocumentType
    {
        return DocumentType::tryFrom($this->value);
    }

    public function label(): string
    {
        return match ($this) {
            self::GstCertificate => 'GST certificate',
            self::PanCard => 'PAN card',
            self::FssaiLicence => 'FSSAI licence',
            self::BankProof => 'Bank proof',
            self::AddressProof => 'Address proof',
            self::DrugLicence => 'Drug licence',
            self::ShopName => 'Shop name',
            self::LegalName => 'Legal name',
            self::BusinessType => 'Business type',
            self::City => 'City',
            self::ShopAddress => 'Shop address',
            self::Sells => 'What you sell',
            self::DeliveryMode => 'Who delivers',
            self::OwnerName => 'Owner name',
            self::OwnerEmail => 'Owner email',
        };
    }
}
