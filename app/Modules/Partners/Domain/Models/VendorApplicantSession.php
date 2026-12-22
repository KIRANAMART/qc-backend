<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Models;

use Illuminate\Auth\Authenticatable as AuthenticatableTrait;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Opened by the SMS code: a business owner works on their own application, and on nothing else. It belongs
 * to the mobile number, so it also opens the application that follows a rejected one. Only the hash of the
 * token is stored.
 *
 * @property string $id
 * @property string $owner_phone
 * @property string $token_hash
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon $last_used_at
 * @property Carbon $expires_at
 */
final class VendorApplicantSession extends Model implements Authenticatable
{
    use AuthenticatableTrait, HasUlids;

    public const TOKEN_PREFIX = 'qcvp_';

    protected $table = 'partners.vendor_applicant_sessions';

    protected $fillable = ['owner_phone', 'token_hash', 'ip_address', 'user_agent', 'last_used_at', 'expires_at'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public static function hash(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public function isUsable(int $idleMinutes): bool
    {
        return $this->expires_at->isFuture() && $this->last_used_at->copy()->addMinutes($idleMinutes)->isFuture();
    }

    /** The newest application of this number: the open one, or the last decided one. */
    public function application(): VendorApplication
    {
        return VendorApplication::query()->where('owner_phone', $this->owner_phone)->orderByDesc('id')->firstOrFail();
    }
}
