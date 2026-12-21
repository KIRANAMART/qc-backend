<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Enums;

/**
 * How much data a staff member sees: platform (all cities) > city (their cities) > stores (their stores).
 */
enum ScopeLevel: string
{
    case Platform = 'platform';
    case City = 'city';
    case Stores = 'stores';

    /** Higher = wider. */
    public function rank(): int
    {
        return match ($this) {
            self::Platform => 3,
            self::City => 2,
            self::Stores => 1,
        };
    }

    public function isWiderThan(self $other): bool
    {
        return $this->rank() > $other->rank();
    }
}
