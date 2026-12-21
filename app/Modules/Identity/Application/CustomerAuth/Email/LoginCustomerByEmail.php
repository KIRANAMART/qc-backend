<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth\Email;

use App\Modules\Identity\Application\CustomerAuth\CustomerAuthException;
use App\Modules\Identity\Application\CustomerAuth\CustomerTokenIssuer;
use App\Modules\Identity\Application\CustomerAuth\CustomerTokens;
use App\Modules\Identity\Domain\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * POST /customer/v1/auth/login: email + password. 5 wrong passwords in a row lock the account
 * for 15 minutes. The email must be confirmed first (403 EMAIL_NOT_VERIFIED).
 */
final class LoginCustomerByEmail
{
    private static ?string $dummyHash = null;

    public function __construct(private readonly CustomerTokenIssuer $issuer) {}

    public function __invoke(string $email, string $password, ?string $ip, ?string $userAgent): CustomerTokens
    {
        $found = Customer::query()->where('email', mb_strtolower(trim($email)))->first();

        if ($found === null) {
            // Same work as a real check, so response time does not reveal which accounts exist.
            Hash::check($password, self::$dummyHash ??= Hash::make('timing-equaliser'));

            throw CustomerAuthException::invalidCredentials();
        }

        // Count the attempt in its own transaction so the counter is saved even when we throw.
        $result = DB::transaction(function () use ($found, $password): Customer|CustomerAuthException {
            /** @var Customer $customer */
            $customer = Customer::query()->lockForUpdate()->findOrFail($found->id);

            if ($customer->isLocked()) {
                return CustomerAuthException::locked(max(1, (int) ceil(now()->diffInSeconds($customer->locked_until, true))));
            }

            if ($customer->password === null || ! Hash::check($password, $customer->password)) {
                return $this->recordFailure($customer);
            }

            if (! $customer->isActive()) {
                return CustomerAuthException::disabled();
            }

            if ($customer->email_verified_at === null) {
                return CustomerAuthException::emailNotVerified();
            }

            return $customer;
        });

        if ($result instanceof CustomerAuthException) {
            throw $result;
        }

        return DB::transaction(fn (): CustomerTokens => $this->issuer->startSession($result, $ip, $userAgent));
    }

    private function recordFailure(Customer $customer): CustomerAuthException
    {
        $attempts = $customer->failed_login_attempts + 1;

        if ($attempts >= (int) config('identity.customer.max_failed_logins')) {
            $minutes = (int) config('identity.customer.lockout_minutes');
            $customer->forceFill(['failed_login_attempts' => 0, 'locked_until' => now()->addMinutes($minutes)])->save();

            return CustomerAuthException::locked($minutes * 60);
        }

        $customer->forceFill(['failed_login_attempts' => $attempts])->save();

        return CustomerAuthException::invalidCredentials();
    }
}
