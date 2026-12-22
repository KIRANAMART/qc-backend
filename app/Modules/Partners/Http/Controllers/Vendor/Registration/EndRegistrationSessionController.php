<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Registration;

use App\Modules\Partners\Http\CurrentApplicant;
use Illuminate\Http\Response;

/**
 * @tags Vendor registration
 */
final class EndRegistrationSessionController
{
    /**
     * Exit.
     *
     * Ends this session. Everything saved stays; coming back needs a new code.
     */
    public function __invoke(CurrentApplicant $applicant): Response
    {
        $applicant->session()->delete();

        return response()->noContent();
    }
}
