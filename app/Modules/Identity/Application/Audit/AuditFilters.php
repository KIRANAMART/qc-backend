<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Audit;

use Illuminate\Support\Carbon;

/** Filters of the audit log list. $system = only entries without a staff actor. */
final readonly class AuditFilters
{
    public function __construct(
        public Carbon $from,
        public Carbon $to,
        public ?string $actorId = null,
        public bool $system = false,
        public ?string $module = null,
        public ?string $action = null,
        public ?string $subjectType = null,
        public ?string $subjectId = null,
        public ?string $cityId = null,
        public ?string $storeId = null,
    ) {}
}
