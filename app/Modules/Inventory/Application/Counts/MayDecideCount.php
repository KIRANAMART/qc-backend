<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Domain\Models\StockCount;

/** Nobody approves what they counted themselves, except a super admin. */
final class MayDecideCount
{
    public function __construct(private readonly CurrentStaffMember $staff) {}

    public function check(StockCount $count): void
    {
        if ($this->countedHere($count) && ! $this->staff->isSuperAdmin()) {
            throw StockException::ownCount();
        }
    }

    public function countedHere(StockCount $count): bool
    {
        return $count->lines()->where('counted_by_id', $this->staff->id())->exists();
    }
}
