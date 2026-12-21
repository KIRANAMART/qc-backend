<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth;

use App\Modules\Identity\Application\CustomerAuth\Google\GoogleIdentity;
use App\Modules\Identity\Domain\Enums\CustomerTicketType;
use App\Modules\Identity\Domain\Models\Customer;
use Illuminate\Support\Facades\DB;

/**
 * POST /customer/v1/auth/otp/verify: sign in with mobile + code. No separate sign up:
 * an unknown number gets a new account. With a Google link token (from Google sign-in of an
 * unknown Google account) the Google account is linked to this number's account.
 */
final class VerifyCustomerOtp
{
    public function __construct(
        private readonly CheckCustomerOtp $check,
        private readonly CustomerTickets $tickets,
        private readonly LinkGoogleAccount $linkGoogle,
        private readonly CustomerTokenIssuer $issuer,
    ) {}

    public function __invoke(string $phone, string $code, ?string $googleLinkToken, ?string $ip, ?string $userAgent): CustomerTokens
    {
        ($this->check)($phone, $code);

        return DB::transaction(function () use ($phone, $googleLinkToken, $ip, $userAgent): CustomerTokens {
            $google = $googleLinkToken === null
                ? null
                : GoogleIdentity::fromArray((array) $this->tickets->redeem(CustomerTicketType::GoogleLink, $googleLinkToken)->payload);

            $customer = Customer::query()->where('phone', $phone)->lockForUpdate()->first();
            $isNew = $customer === null;

            if ($customer === null) {
                $customer = Customer::query()->create(['phone' => $phone, 'phone_verified_at' => now()]);
            } elseif (! $customer->isActive()) {
                throw CustomerAuthException::disabled();
            } elseif ($customer->phone_verified_at === null) {
                $customer->forceFill(['phone_verified_at' => now()])->save();
            }

            if ($google !== null) {
                ($this->linkGoogle)($customer, $google);
            }

            return $this->issuer->startSession($customer, $ip, $userAgent, $isNew);
        });
    }
}
