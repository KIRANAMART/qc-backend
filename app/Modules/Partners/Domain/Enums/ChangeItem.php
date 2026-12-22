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

    /**
     * The typed details that belong to this item. Every detail belongs to exactly one item.
     *
     * @return non-empty-list<string> columns of vendor_applications
     */
    public function fields(): array
    {
        return match ($this) {
            self::GstCertificate => ['gstin'],
            self::PanCard => ['pan'],
            self::FssaiLicence => ['fssai_number', 'fssai_valid_until'],
            self::BankProof => ['bank_account_name', 'bank_account_number', 'bank_ifsc'],
            self::AddressProof => ['address_proof_type'],
            self::DrugLicence => ['drug_licence_number', 'drug_licence_valid_until'],
            self::ShopName => ['shop_name'],
            self::LegalName => ['legal_name'],
            self::BusinessType => ['business_type'],
            self::City => ['city_id'],
            self::ShopAddress => ['building_street', 'area', 'pincode'],
            self::Sells => ['sells'],
            self::DeliveryMode => ['delivery_mode'],
            self::OwnerName => ['owner_name'],
            self::OwnerEmail => ['owner_email'],
        };
    }

    public static function forDocument(DocumentType $type): self
    {
        return self::from($type->value);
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
