<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Requests\Admin;

use App\Http\Api\ProblemException;
use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Pricing\Http\Requests\PricingRequest;

/** Limits and commission of vendors and the MRP count everywhere, so only staff of all cities work with them. */
class AllCitiesRequest extends PricingRequest
{
    public function authorize(CurrentStaffScope $scope): bool
    {
        return $scope->coversAllCities();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }

    protected function failedAuthorization(): never
    {
        throw new ProblemException(403, 'FORBIDDEN', 'Only staff with access to all cities can do this.');
    }
}
