<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Single-use set-password (invite, 48 h) or reset (30 min) link of a vendor user (hash only).
 *
 * @property int $id
 * @property string $vendor_user_id
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 */
final class VendorPasswordReset extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'identity.vendor_password_resets';

    protected $fillable = ['vendor_user_id', 'token_hash', 'expires_at'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function isUsable(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
