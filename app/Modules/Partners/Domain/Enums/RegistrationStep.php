<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

/** The steps of the registration form that save something. The last one, review, only sends. */
enum RegistrationStep: string
{
    case Business = 'business';
    case Owner = 'owner';
    case Documents = 'documents';
    case Bank = 'bank';

    /** @return non-empty-list<ChangeItem> */
    public function items(): array
    {
        return match ($this) {
            self::Business => [ChangeItem::ShopName, ChangeItem::LegalName, ChangeItem::BusinessType, ChangeItem::City,
                ChangeItem::ShopAddress, ChangeItem::Sells, ChangeItem::DeliveryMode],
            self::Owner => [ChangeItem::OwnerName, ChangeItem::OwnerEmail],
            self::Documents => [ChangeItem::GstCertificate, ChangeItem::PanCard, ChangeItem::FssaiLicence,
                ChangeItem::AddressProof, ChangeItem::DrugLicence],
            self::Bank => [ChangeItem::BankProof],
        };
    }

    public static function of(ChangeItem $item): self
    {
        foreach (self::cases() as $step) {
            if (in_array($item, $step->items(), true)) {
                return $step;
            }
        }

        throw new \LogicException("{$item->value} belongs to no step.");
    }
}
