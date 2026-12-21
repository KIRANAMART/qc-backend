<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One signed-in customer device. Rolling: every refresh moves expires_at 30 days ahead.
 *
 * @property string $id
 * @property string $customer_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon $last_used_at
 * @property Carbon $expires_at
 * @property Carbon|null $revoked_at
 * @property string|null $revoke_reason
 * @property-read Customer $customer
 */
final class CustomerSession extends Model
{
    use HasUlids;

    public const REVOKED_LOGOUT = 'logout';

    public const REVOKED_REFRESH_REUSE = 'refresh_reuse';

    public const REVOKED_PASSWORD_RESET = 'password_reset';

    protected $table = 'identity.customer_sessions';

    protected $fillable = ['customer_id', 'ip_address', 'user_agent', 'last_used_at', 'expires_at'];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasMany<CustomerSessionToken, $this> */
    public function tokens(): HasMany
    {
        return $this->hasMany(CustomerSessionToken::class);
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
