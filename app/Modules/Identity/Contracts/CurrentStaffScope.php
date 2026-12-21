<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/**
 * Which cities and stores the signed-in staff member may see, for list queries and "all cities only" actions of
 * other modules (KAN-259). Single records are checked by the staff.permission middleware, see
 * BelongsToCityOrStore.
 */
interface CurrentStaffScope
{
    /** True for staff with the "All cities" scope. False when nobody is signed in. */
    public function coversAllCities(): bool;

    /**
     * City ids whose city-level records the staff member sees; null = every city.
     * Empty for staff limited to single stores and when nobody is signed in.
     *
     * @return list<string>|null
     */
    public function cityIds(): ?array;

    /**
     * Store ids for staff limited to single stores; null = not limited to stores, use cityIds() (KAN-260).
     *
     * @return list<string>|null
     */
    public function storeIds(): ?array;
}
