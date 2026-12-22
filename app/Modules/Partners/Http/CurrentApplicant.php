<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http;

use App\Modules\Partners\Domain\Models\VendorApplicantSession;
use App\Modules\Partners\Domain\Models\VendorApplication;
use Illuminate\Support\Facades\Auth;

/** The signed-in applicant. The application always comes from the session, never from an id in the request. */
final class CurrentApplicant
{
    public const GUARD = 'vendor-applicant';

    public function session(): VendorApplicantSession
    {
        $session = Auth::guard(self::GUARD)->user();
        if (! $session instanceof VendorApplicantSession) {
            throw new \LogicException('No applicant on this request; is the route behind auth:vendor-applicant?');
        }

        return $session;
    }

    public function application(): VendorApplication
    {
        return $this->session()->application();
    }
}
