<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

/**
 * The state machine of a vendor application (KAN-335):
 *
 *   draft ──► submitted ──► approved
 *               ▲  │  └────► rejected
 *               │  ▼
 *        changes_requested
 *
 * "Resubmitted" in the admin web is submitted with a submit count of 2 or more, not a status of its own.
 */
enum VendorApplicationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case ChangesRequested = 'changes_requested';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /** @return list<self> */
    public function next(): array
    {
        return match ($this) {
            self::Draft, self::ChangesRequested => [self::Submitted],
            self::Submitted => [self::ChangesRequested, self::Approved, self::Rejected],
            self::Approved, self::Rejected => [],
        };
    }

    public function canBecome(self $status): bool
    {
        return in_array($status, $this->next(), true);
    }

    public function isDraft(): bool
    {
        return $this === self::Draft;
    }

    /** Approved and rejected are final. */
    public function isFinal(): bool
    {
        return $this->next() === [];
    }

    /**
     * What staff can see. A draft belongs to the vendor until it is submitted.
     *
     * @return list<self>
     */
    public static function visibleToStaff(): array
    {
        return [self::Submitted, self::ChangesRequested, self::Approved, self::Rejected];
    }
}
