<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Models;

use App\Modules\Identity\Domain\Enums\TokenType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Access or refresh token of a session. Only the SHA-256 hash is stored.
 *
 * @property int $id
 * @property string $staff_session_id
 * @property TokenType $type
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 * @property Carbon $created_at
 * @property-read StaffSession $session
 */
final class StaffSessionToken extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'identity.staff_session_tokens';

    protected $fillable = ['staff_session_id', 'type', 'token_hash', 'expires_at'];

    protected function casts(): array
    {
        return [
            'type' => TokenType::class,
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StaffSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(StaffSession::class, 'staff_session_id');
    }

    public static function hash(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public static function findByToken(string $plainToken, TokenType $type): ?self
    {
        return self::query()
            ->where('token_hash', self::hash($plainToken))
            ->where('type', $type->value)
            ->first();
    }
}
