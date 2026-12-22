<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Stores\Contracts\Cities\FindsCities;

/** Loads what the review page needs, fresh from the database. */
final class DescribeApplication
{
    public const DECIDE = 'partners.onboarding.approve';

    public function __construct(
        private readonly FindsCities $cities,
        private readonly ApplicationChecks $checks,
        private readonly CurrentStaffMember $staff,
    ) {}

    public function __invoke(VendorApplication $application): ApplicationDetail
    {
        $application->load(['documents', 'events', 'vendor', 'previousApplication']);
        $city = $this->cities->byIds([(string) $application->city_id])[(string) $application->city_id] ?? null;

        return new ApplicationDetail($application, $city, ($this->checks)($application, $city), $this->staff->can(self::DECIDE));
    }
}
