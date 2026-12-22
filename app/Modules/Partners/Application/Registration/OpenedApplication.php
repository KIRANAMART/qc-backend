<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Registration;

use App\Modules\Partners\Domain\Models\VendorApplicantSession;

/** After the right code. The plain token exists only in this response. */
final readonly class OpenedApplication
{
    public function __construct(
        public VendorApplicantSession $session,
        public string $token,
        /** The first time this number registers. */
        public bool $isNew,
        public RegistrationDetail $detail,
    ) {}
}
