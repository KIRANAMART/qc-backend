<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth\Email;

use App\Modules\Identity\Application\CustomerAuth\CustomerAuthException;
use App\Modules\Identity\Domain\Models\Customer;
use Illuminate\Support\Facades\DB;

/**
 * POST /customer/v1/auth/register: email + password account. The email must be confirmed (24 h link)
 * before the first email login. A mobile is added later (OTP) when the customer checks out.
 * An email that already belongs to an account (OTP, Google or email) is refused: no duplicates.
 */
final class RegisterCustomerByEmail
{
    public function __construct(private readonly SendCustomerEmailVerification $verification) {}

    public function __invoke(string $email, string $password, ?string $name): Customer
    {
        $email = mb_strtolower(trim($email));

        $customer = DB::transaction(function () use ($email, $password, $name): Customer {
            if (Customer::query()->where('email', $email)->lockForUpdate()->exists()) {
                throw CustomerAuthException::emailTaken();
            }

            return Customer::query()->create(['email' => $email, 'password' => $password, 'name' => $name]);
        });

        ($this->verification)($customer);

        return $customer;
    }
}
