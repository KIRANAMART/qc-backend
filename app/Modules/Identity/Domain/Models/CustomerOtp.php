<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Models;

use App\Modules\Identity\Domain\Enums\OtpPurpose;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * OTP state of one mobile number: the current code (HMAC only), resend window and wrong-code lockout.
 *
 * @property int $id
 * @property string $phone
 * @property string|null $code_hash
 * @property Carbon|null $expires_at
 * @property int $failed_attempts
 * @property int $send_count
 * @property Carbon|null $window_started_at
 * @property Carbon|null $last_sent_at
 * @property Carbon|null $locked_until
 */
final class CustomerOtp extends Model
{
    protected $table = 'identity.customer_otps';

    protected $fillable = ['phone'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'window_started_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'locked_until' => 'datetime',
        ];
    }

    /** HMAC with the app key: a leaked table does not reveal codes, even though they are only 6 digits. */
    public static function hashCode(string $phone, string $code, OtpPurpose $purpose = OtpPurpose::CustomerLogin): string
    {
        $purposePart = $purpose === OtpPurpose::CustomerLogin ? '' : '|'.$purpose->value;

        return hash_hmac('sha256', $phone.'|'.$code.$purposePart, (string) config('app.key'));
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }
}
