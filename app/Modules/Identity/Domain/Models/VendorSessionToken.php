<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Models;

use App\Modules\Identity\Domain\Enums\TokenType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Access or refresh token of a vendor session. Only the SHA-256 hash is stored.
 *
 * @property int $id
 * @property string $vendor_session_id
 * @property TokenType $type
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 * @property Carbon $created_at
 * @property-read VendorSession $session
 */
final class VendorSessionToken extends Model
{
    public const UPDATED_AT = null;

    public const ACCESS_PREFIX = 'qcva_';

    public const REFRESH_PREFIX = 'qcvr_';

    protected $table = 'identity.vendor_session_tokens';

    protected $fillable = ['vendor_session_id', 'type', 'token_hash', 'expires_at'];

    protected function casts(): array
    {
        return [
            'type' => TokenType::class,
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<VendorSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(VendorSession::class, 'vendor_session_id');
    }

    public static function prefix(TokenType $type): string
    {
        return $type === TokenType::Access ? self::ACCESS_PREFIX : self::REFRESH_PREFIX;
    }

    public static function hash(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }
}
