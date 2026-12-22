<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Registration;

use App\Modules\Partners\Domain\Enums\RegistrationStep;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Stores\Contracts\Cities\FindsCities;

/** GET /vendor/v1/partners/application, and the answer after every save. Fresh from the database. */
final class DescribeRegistration
{
    public function __construct(
        private readonly FindsCities $cities,
        private readonly ApplicationProblems $problems,
    ) {}

    public function __invoke(VendorApplication $application): RegistrationDetail
    {
        $application = VendorApplication::query()->with(['documents', 'events', 'latestEvent'])->findOrFail($application->id);
        $cityId = $application->city_id;

        return new RegistrationDetail(
            $application,
            $cityId === null ? null : $this->cities->byIds([$cityId])[$cityId] ?? null,
            array_values(array_filter(RegistrationStep::cases(),
                fn (RegistrationStep $step): bool => $this->problems->of($application, $step->items()) === [])),
            $application->openItems(),
        );
    }
}
