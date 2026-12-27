<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Enums;

/**
 * Fixed vendor portal roles (IAM-W6). Vendors can't make their own roles.
 *   owner    one per vendor, made at vendor onboarding; manages staff, profile and locations. Owner change goes through support.
 *   manager  orders, products and inventory; sees the staff list, profile and locations, and switches a location on or off.
 *   packer   pick and pack only; no Staff, Profile or Locations page, lands on Orders.
 */
enum VendorRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Packer = 'packer';

    /**
     * Permission codes of the role (<area>.<action>). Checked by route middleware "vendor.permission:<code>".
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner => [
                'staff.view', 'staff.manage',
                'orders.view', 'orders.manage', 'orders.pack',
                'listings.view', 'listings.manage',
                'prices.view', 'prices.manage',
                'inventory.view', 'inventory.manage',
                'profile.view', 'profile.manage',
                'locations.view', 'locations.switch', 'locations.manage',
            ],
            self::Manager => [
                'staff.view',
                'orders.view', 'orders.manage', 'orders.pack',
                'listings.view', 'listings.manage',
                'prices.view', 'prices.manage',
                'inventory.view', 'inventory.manage',
                'profile.view',
                'locations.view', 'locations.switch',
            ],
            self::Packer => ['orders.view', 'orders.pack'],
        };
    }

    public function can(string $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    /**
     * Roles an owner can give from the portal (the owner role is never handed out here).
     *
     * @return list<self>
     */
    public static function assignable(): array
    {
        return [self::Manager, self::Packer];
    }
}
