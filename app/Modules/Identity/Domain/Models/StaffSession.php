<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One signed-in device. Revoking the session ends all of its tokens at once.
 *
 * @property string $id
 * @property string $staff_user_id
 * @property bool $remember
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon $last_used_at
 * @property Carbon $expires_at
 * @property Carbon|null $revoked_at
 * @property string|null $revoke_reason
 * @property-read StaffUser $staffUser
 */
final class StaffSession extends Model
{
    use HasUlids;

    public const REVOKED_LOGOUT = 'logout';

    public const REVOKED_REFRESH_REUSE = 'refresh_reuse';

    public const REVOKED_IDLE = 'idle';

    public const REVOKED_PASSWORD_RESET = 'password_reset';

    public const REVOKED_DEACTIVATED = 'deactivated';

    protected $table = 'identity.staff_sessions';

    protected $fillable = ['staff_user_id', 'remember', 'ip_address', 'user_agent', 'last_used_at', 'expires_at'];

    protected function casts(): array
    {
        return [
            'remember' => 'boolean',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StaffUser, $this> */
    public function staffUser(): BelongsTo
    {
        return $this->belongsTo(StaffUser::class);
    }

    /** @return HasMany<StaffSessionToken, $this> */
    public function tokens(): HasMany
    {
        return $this->hasMany(StaffSessionToken::class);
    }

    public function isUsable(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }

    public function revoke(string $reason): void
    {
        if ($this->revoked_at !== null) {
            return;
        }

        $this->forceFill(['revoked_at' => now(), 'revoke_reason' => $reason])->save();
    }
}
