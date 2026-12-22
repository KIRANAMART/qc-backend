<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;

/** Tab, search and filters of the applications list. */
final readonly class ApplicationFilters
{
    public function __construct(
        /** Null = every status staff can see. */
        public ?VendorApplicationStatus $status = null,
        public ?string $search = null,
        public ?string $cityId = null,
        public ?DeliveryMode $deliveryMode = null,
        /** Null = oldest first for work that waits (submitted, changes requested), else newest first. */
        public ?bool $newestFirst = null,
        public int $perPage = 20,
    ) {}

    public function descending(): bool
    {
        return $this->newestFirst
            ?? ! in_array($this->status, [VendorApplicationStatus::Submitted, VendorApplicationStatus::ChangesRequested], true);
    }
}
