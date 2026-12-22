<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Customer;

use App\Modules\Stores\Contracts\Serviceability\ChecksServiceability;
use App\Modules\Stores\Http\Requests\Customer\CheckServiceabilityRequest;
use App\Modules\Stores\Http\Resources\ServiceabilityResource;

/**
 * @tags Serviceability
 */
final class CheckServiceabilityController
{
    /**
     * Check if we deliver to a place.
     *
     * Always 200: serviceable by our own stores, or the reason why not, and the vendors that deliver there.
     * POST, so the exact location of a customer never lands in a URL or an access log. Nothing is saved. Ask
     * again on a new visit and at checkout.
     *
     * @unauthenticated
     */
    public function __invoke(CheckServiceabilityRequest $request, ChecksServiceability $serviceability): ServiceabilityResource
    {
        return new ServiceabilityResource($serviceability->at($request->latitude(), $request->longitude()));
    }
}
