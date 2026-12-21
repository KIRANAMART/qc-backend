<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth;

use App\Modules\Identity\Domain\Models\Customer;
use Illuminate\Support\Facades\DB;

/**
 * POST /customer/v1/auth/me/phone: a signed-in customer without a mobile (email or Google account)
 * verifies one with an OTP. A number that already has its own account is refused (no duplicates,
 * no silent merge): the customer signs in with OTP on that number instead.
 */
final class AddCustomerPhone
{
    public function __construct(private readonly CheckCustomerOtp $check) {}

    public function __invoke(Customer $customer, string $phone, string $code): Customer
    {
        if (Customer::query()->where('phone', $phone)->whereKeyNot($customer->id)->exists()) {
            throw CustomerAuthException::phoneTaken();
        }

        ($this->check)($phone, $code);

        return DB::transaction(function () use ($customer, $phone): Customer {
            if (Customer::query()->where('phone', $phone)->whereKeyNot($customer->id)->lockForUpdate()->exists()) {
                throw CustomerAuthException::phoneTaken();
            }

            $customer->forceFill(['phone' => $phone, 'phone_verified_at' => now()])->save();

            return $customer;
        });
    }
}
