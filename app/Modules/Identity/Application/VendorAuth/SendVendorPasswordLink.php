<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

use App\Modules\Identity\Domain\Models\VendorPasswordReset;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Identity\Infrastructure\Notifications\VendorPasswordLinkNotification;
use App\Modules\Notifications\Contracts\SmsSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates a single-use set-password link and sends it by SMS (mobile is the login id) and, when the user
 * added one, by email. Used for the invite of a new vendor's owner and of new staff (48 h) and for "forgot password" (30 min).
 * Only the newest link works. Sent after commit so a rolled-back change never sends a link.
 */
final class SendVendorPasswordLink
{
    public const INVITE = 'invite';

    /** The first login of a vendor that was just approved (KAN-314). */
    public const OWNER_INVITE = 'owner_invite';

    public const RESET = 'reset';

    public function __construct(private readonly SmsSender $sms) {}

    /** @param  self::INVITE|self::OWNER_INVITE|self::RESET  $kind */
    public function __invoke(VendorUser $user, string $kind): void
    {
        $plain = Str::random(64);
        $hours = (int) config('identity.vendor.invite_hours');
        $minutes = (int) config('identity.vendor.password_reset_minutes');
        $expiresAt = $kind === self::RESET
            ? now()->addMinutes($minutes)
            : now()->addHours($hours);

        VendorPasswordReset::query()->where('vendor_user_id', $user->id)->whereNull('used_at')->delete();
        VendorPasswordReset::query()->create([
            'vendor_user_id' => $user->id,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => $expiresAt,
        ]);

        $url = config($kind === self::RESET ? 'identity.vendor.password_reset_url' : 'identity.vendor.invite_url')
            .'?'.http_build_query(['token' => $plain]);
        $message = match ($kind) {
            self::OWNER_INVITE => "KiranaMart: your shop is approved. Set your password for the vendor portal (link valid {$hours} h): {$url}",
            self::INVITE => "KiranaMart: you are added to your store's vendor portal. Set your password (link valid {$hours} h): {$url}",
            self::RESET => "KiranaMart: reset your vendor portal password (link valid {$minutes} min, works once): {$url}",
        };

        DB::afterCommit(function () use ($user, $message, $kind, $url): void {
            $this->sms->send($user->phone, $message);

            if ($user->email !== null) {
                $user->notify(new VendorPasswordLinkNotification($kind, $url));
            }
        });
    }
}
