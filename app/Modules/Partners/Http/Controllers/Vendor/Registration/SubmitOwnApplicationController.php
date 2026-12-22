<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Registration;

use App\Modules\Partners\Application\Registration\DescribeRegistration;
use App\Modules\Partners\Application\Registration\SendApplication;
use App\Modules\Partners\Http\CurrentApplicant;
use App\Modules\Partners\Http\Requests\Vendor\Registration\SubmitApplicationRequest;
use App\Modules\Partners\Http\Resources\OwnApplicationResource;

/**
 * @tags Vendor registration
 */
final class SubmitOwnApplicationController
{
    /**
     * Submit, or send again after changes.
     *
     * Every step is checked again: 409 VENDOR_APPLICATION_INCOMPLETE has missing[] with step, item, field and
     * message. The first time both boxes must be ticked (400). After a change request every asked item must be
     * changed, else 409 VENDOR_APPLICATION_NOT_ALL_FIXED with items[]. Sent already, for example from another
     * tab: 409 VENDOR_APPLICATION_ALREADY_SUBMITTED. The owner gets an SMS and an email.
     */
    public function __invoke(SubmitApplicationRequest $request, CurrentApplicant $applicant, SendApplication $send, DescribeRegistration $describe): OwnApplicationResource
    {
        return new OwnApplicationResource($describe($send(
            $applicant->application(),
            detailsConfirmed: $request->boolean('details_confirmed'),
            termsAccepted: $request->boolean('terms_accepted'),
        )));
    }
}
