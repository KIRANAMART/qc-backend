<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Customer;

use App\Modules\Identity\Contracts\CurrentCustomer;
use App\Modules\Stores\Application\ServiceRequests\RequestService;
use App\Modules\Stores\Http\Requests\Customer\CreateServiceRequestRequest;
use App\Modules\Stores\Http\Resources\ServiceRequestResource;

/**
 * @tags Serviceability
 */
final class CreateServiceRequestController
{
    /**
     * Ask for a message when we deliver to a place.
     *
     * "Notify me" on the not-serviceable page. No login needed. A number is saved once per pincode and
     * deleted after 12 months. 409 PLACE_ALREADY_SERVED when a store delivers there by now. At most 5 per
     * hour per IP address.
     *
     * @unauthenticated
     */
    public function __invoke(CreateServiceRequestRequest $request, RequestService $requestService, CurrentCustomer $customer): ServiceRequestResource
    {
        return new ServiceRequestResource($requestService($request->serviceRequest(), $customer->verifiedPhone()));
    }
}
