<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Registration;

use App\Modules\Identity\Contracts\ConfirmsApplicantMobile;
use App\Modules\Identity\Contracts\FindsVendorPeople;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\VendorApplicantSession;
use App\Modules\Partners\Domain\Models\VendorApplication;
use Illuminate\Support\Facades\DB;

/**
 * POST /vendor/v1/partners/registration/otp/verify: the right code starts an application, or opens the one
 * this number has. A number with a vendor login must sign in; an approved owner who did not set a password
 * yet still sees the status page.
 */
final class OpenApplication
{
    public function __construct(
        private readonly ConfirmsApplicantMobile $mobile,
        private readonly FindsVendorPeople $people,
        private readonly DescribeRegistration $describe,
    ) {}

    public function __invoke(string $phone, string $code, ?string $ip, ?string $userAgent): OpenedApplication
    {
        $this->mobile->confirm($phone, $code);

        return DB::transaction(function () use ($phone, $ip, $userAgent): OpenedApplication {
            // Two tabs with two codes: the second waits, then finds the draft of the first.
            DB::statement('select pg_advisory_xact_lock(hashtextextended(?, 0))', ["partners.applicant.{$phone}"]);

            $application = VendorApplication::query()->where('owner_phone', $phone)->orderByDesc('id')->first();
            $login = $this->people->byPhone($phone);
            $justApproved = $login?->status === 'invited' && $application?->status === VendorApplicationStatus::Approved;
            if ($login !== null && ! $justApproved) {
                throw RegistrationException::alreadyVendor();
            }

            $isNew = $application === null;
            $application ??= VendorApplication::query()->create(['owner_phone' => $phone]);

            $token = VendorApplicantSession::TOKEN_PREFIX.rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
            $session = VendorApplicantSession::query()->create([
                'owner_phone' => $phone,
                'token_hash' => VendorApplicantSession::hash($token),
                'ip_address' => $ip,
                'user_agent' => $userAgent === null ? null : mb_substr($userAgent, 0, 255),
                'last_used_at' => now(),
                'expires_at' => now()->addDays((int) config('partners.registration.session_days')),
            ]);

            return new OpenedApplication($session, $token, $isNew, ($this->describe)($application));
        });
    }
}
