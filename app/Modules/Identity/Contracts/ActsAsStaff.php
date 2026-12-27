<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

use Closure;

/**
 * Lets a queued job do what a staff member started, in their name (KAN-407): CurrentStaffMember, CurrentStaffScope and
 * the audit log see that person until the work is done. Their rights are checked again now, not when they pressed the button.
 */
interface ActsAsStaff
{
    /**
     * @template T
     *
     * @param  list<string>  $permissions  all of them are needed
     * @param  Closure(): T  $work
     * @return T
     *
     * @throws StaffMayNotAct when the account was switched off or lost a permission
     */
    public function run(string $staffId, array $permissions, Closure $work): mixed;
}
