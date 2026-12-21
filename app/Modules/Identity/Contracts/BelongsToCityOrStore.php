<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/**
 * A record of another module that lives in a city or a store (city, dark store, order, stock...).
 * When a route parameter implements this, the staff.permission middleware answers 404 unless the
 * signed-in staff member's scope covers it (KAN-259).
 *
 *   city only      platform staff and staff of that city
 *   city + store   also staff of that store
 */
interface BelongsToCityOrStore
{
    public function staffScopeCityId(): string;

    /** Null for a record of the whole city: staff limited to single stores do not see it. */
    public function staffScopeStoreId(): ?string;
}
