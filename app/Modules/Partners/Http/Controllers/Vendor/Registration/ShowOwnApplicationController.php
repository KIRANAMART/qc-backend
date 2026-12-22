<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Registration;

use App\Modules\Partners\Application\Registration\DescribeRegistration;
use App\Modules\Partners\Http\CurrentApplicant;
use App\Modules\Partners\Http\Resources\OwnApplicationResource;

/**
 * @tags Vendor registration
 */
final class ShowOwnApplicationController
{
    /**
     * Show the own application and its status.
     *
     * For the form (status draft) and the status page (everything else).
     */
    public function __invoke(CurrentApplicant $applicant, DescribeRegistration $describe): OwnApplicationResource
    {
        return new OwnApplicationResource($describe($applicant->application()));
    }
}
