<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

/**
 * A record that belongs to a city or store (staff user, later store, order, stock...). When a route
 * parameter implements this, RequireStaffPermission returns 404 unless the signed-in staff member's
 * scope covers it, so a city head never sees another city's records (and can't tell they exist).
 */
interface InStaffScope
{
    public function accessScope(): AccessScope;
}
