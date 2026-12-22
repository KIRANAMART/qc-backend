<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Registration;

use App\Modules\Partners\Application\Registration\DescribeRegistration;
use App\Modules\Partners\Application\Registration\StartNewApplication;
use App\Modules\Partners\Http\CurrentApplicant;
use App\Modules\Partners\Http\Resources\OwnApplicationResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Vendor registration
 */
final class StartNewApplicationController
{
    /**
     * Start a new application after a reject.
     *
     * The typed details are copied, the files must be uploaded again. 409 VENDOR_APPLICATION_NOT_REJECTED when
     * the last application was not rejected.
     */
    public function __invoke(CurrentApplicant $applicant, StartNewApplication $start, DescribeRegistration $describe): JsonResponse
    {
        return (new OwnApplicationResource($describe($start($applicant->application()))))->response()->setStatusCode(201);
    }
}
