<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Registration;

use App\Modules\Partners\Application\Registration\DescribeRegistration;
use App\Modules\Partners\Application\Registration\SaveApplicationStep;
use App\Modules\Partners\Domain\Enums\RegistrationStep;
use App\Modules\Partners\Http\CurrentApplicant;
use App\Modules\Partners\Http\Requests\Vendor\Registration\SaveDocumentsRequest;
use App\Modules\Partners\Http\Resources\OwnApplicationResource;

/**
 * @tags Vendor registration
 */
final class SaveDocumentsStepController
{
    /**
     * Save the documents step.
     *
     * The numbers typed next to the files. A missing file is an error too when complete = true; its field is the document type.
     * Fields you leave out stay as they are. Also for fixing what staff asked for: a detail that is not in
     * open_items gets 409 VENDOR_APPLICATION_ITEM_LOCKED. After submit: 409 VENDOR_APPLICATION_ALREADY_SUBMITTED
     * or VENDOR_APPLICATION_ALREADY_DECIDED.
     */
    public function __invoke(SaveDocumentsRequest $request, CurrentApplicant $applicant, SaveApplicationStep $save, DescribeRegistration $describe): OwnApplicationResource
    {
        return new OwnApplicationResource($describe($save($applicant->application(), RegistrationStep::Documents, $request->values(), $request->complete())));
    }
}
