<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Access;

use App\Modules\Identity\Contracts\CurrentCustomer;
use App\Modules\Identity\Domain\Models\Customer;
use Illuminate\Contracts\Auth\Factory;

/** The customer behind the bearer token of the current request. */
final class SignedInCustomer implements CurrentCustomer
{
    public function __construct(private readonly Factory $auth) {}

    public function id(): ?string
    {
        $user = $this->auth->guard('customer')->user();

        return $user instanceof Customer ? $user->id : null;
    }

    public function verifiedPhone(): ?string
    {
        $user = $this->auth->guard('customer')->user();

        return $user instanceof Customer && $user->phone_verified_at !== null ? $user->phone : null;
    }

    public function verifiedEmail(): ?string
    {
        $user = $this->auth->guard('customer')->user();

        return $user instanceof Customer && $user->email_verified_at !== null ? $user->email : null;
    }
}
