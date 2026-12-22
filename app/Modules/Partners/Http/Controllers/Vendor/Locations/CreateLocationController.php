<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Locations;

use App\Modules\Partners\Application\Locations\CreateLocation;
use App\Modules\Partners\Application\Locations\DescribeLocations;
use App\Modules\Partners\Http\CurrentVendor;
use App\Modules\Partners\Http\Requests\Vendor\Locations\CreateLocationRequest;
use App\Modules\Partners\Http\Resources\OwnLocationResource;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * @tags Locations
 */
final class CreateLocationController
{
    /**
     * Add a location.
     *
     * Address and pin are enough: without hours or delivery area it is in setup. A complete one starts closed, until
     * you switch it on. With delivery_mode dark_store_stock send null for the area and hours and no closures. 409
     * LOCATION_LIMIT_REACHED after 20 locations. Needs permission locations.manage (owner).
     */
    public function __invoke(CreateLocationRequest $request, CurrentVendor $vendor, CreateLocation $create, DescribeLocations $describe): JsonResponse
    {
        return (new OwnLocationResource($describe->one($create($vendor->get(), $request->location()))))
            ->response()->setStatusCode(Response::HTTP_CREATED);
    }
}
