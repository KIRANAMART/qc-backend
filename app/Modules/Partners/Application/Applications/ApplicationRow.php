<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Stores\Contracts\Cities\CitySummary;

/** One line of the applications list. */
final readonly class ApplicationRow
{
    public function __construct(
        public VendorApplication $application,
        public ?CitySummary $city,
    ) {}
}
