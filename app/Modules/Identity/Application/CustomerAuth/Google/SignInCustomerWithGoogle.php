<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth\Google;

use App\Modules\Identity\Application\CustomerAuth\CustomerAuthException;
use App\Modules\Identity\Application\CustomerAuth\CustomerTickets;
use App\Modules\Identity\Application\CustomerAuth\CustomerTokenIssuer;
use App\Modules\Identity\Application\CustomerAuth\LinkGoogleAccount;
use App\Modules\Identity\Domain\Enums\CustomerTicketType;
use App\Modules\Identity\Domain\Models\Customer;
use Illuminate\Support\Facades\DB;

/**
 * POST /customer/v1/auth/google:
 *   1. Google account already linked -> signed in.
 *   2. Google email (verified by Google) matches an account -> Google is linked to it, signed in.
 *   3. Otherwise -> 202 with a link token; the app asks for the mobile, sends an OTP and calls
 *      otp/verify with the link token, which links Google to that number's account (new or existing).
 */
final class SignInCustomerWithGoogle
{
    public function __construct(
        private readonly VerifiesGoogleIdToken $verifier,
        private readonly LinkGoogleAccount $linkGoogle,
        private readonly CustomerTickets $tickets,
        private readonly CustomerTokenIssuer $issuer,
    ) {}

    public function __invoke(string $idToken, ?string $ip, ?string $userAgent): GoogleSignInResult
    {
        $google = $this->verifier->verify($idToken);

        if ($google->subject === '') {
            throw CustomerAuthException::invalidGoogleToken();
        }

        return DB::transaction(function () use ($google, $ip, $userAgent): GoogleSignInResult {
            $customer = Customer::query()->where('google_sub', $google->subject)->lockForUpdate()->first();

            if ($customer === null && $google->email !== null && $google->emailVerified) {
                $customer = Customer::query()->where('email', mb_strtolower($google->email))->lockForUpdate()->first();
            }

            if ($customer === null) {
                $minutes = (int) config('identity.customer.google_link_minutes');
                [$plain, $ticket] = $this->tickets->issue(CustomerTicketType::GoogleLink, null, $minutes, $google->toArray());

                return GoogleSignInResult::phoneRequired($plain, $ticket->expires_at, $google);
            }

            if (! $customer->isActive()) {
                throw CustomerAuthException::disabled();
            }

            ($this->linkGoogle)($customer, $google);

            return GoogleSignInResult::signedIn($this->issuer->startSession($customer, $ip, $userAgent));
        });
    }
}
