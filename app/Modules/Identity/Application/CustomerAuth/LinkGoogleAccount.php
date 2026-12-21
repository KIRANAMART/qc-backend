<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth;

use App\Modules\Identity\Application\CustomerAuth\Google\GoogleIdentity;
use App\Modules\Identity\Domain\Models\Customer;

/**
 * Links a verified Google account to a customer: Google id, and the Google email when the account
 * has none yet (marked verified, Google checked it). Never takes an email that another account uses.
 */
final class LinkGoogleAccount
{
    public function __invoke(Customer $customer, GoogleIdentity $google): void
    {
        if ($customer->google_sub === null && ! Customer::query()->where('google_sub', $google->subject)->exists()) {
            $customer->google_sub = $google->subject;
        }

        $email = $google->email === null ? null : mb_strtolower($google->email);

        if ($email !== null && $google->emailVerified) {
            if ($customer->email === null && ! Customer::query()->where('email', $email)->exists()) {
                $customer->forceFill(['email' => $email, 'email_verified_at' => now()]);
            } elseif ($customer->email === $email && $customer->email_verified_at === null) {
                $customer->email_verified_at = now();
            }
        }

        if ($customer->name === null && $google->name !== null) {
            $customer->name = mb_substr($google->name, 0, 120);
        }

        $customer->save();
    }
}
