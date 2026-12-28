<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Adjustments;

/** Which adjustments need a second person. */
final class ApprovalLimit
{
    public static function paise(): int
    {
        return (int) config('inventory.adjustments.approval_above_paise');
    }

    /** Also when nobody knows the value. */
    public static function isAbove(?int $valuePaise): bool
    {
        return $valuePaise === null || $valuePaise > self::paise();
    }
}
