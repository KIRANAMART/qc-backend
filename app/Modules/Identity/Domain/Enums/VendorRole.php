<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Enums;

/**
 * Fixed vendor portal roles (IAM-W6). Vendors can't make their own roles.
 *   owner    one per vendor, made at vendor onboarding; manages staff. Owner change goes through support.
 *   manager  orders and inventory; sees the staff list.
 *   packer   pick and pack only; no Staff page, lands on Orders.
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
                'inventory.view', 'inventory.manage',
            ],
            self::Manager => [
                'staff.view',
                'orders.view', 'orders.manage', 'orders.pack',
                'inventory.view', 'inventory.manage',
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
