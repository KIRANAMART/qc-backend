<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Models;

use App\Modules\Identity\Domain\Enums\CustomerTicketType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Single-use ticket (email verification, password reset, Google link). Only the SHA-256 hash is stored.
 *
 * @property int $id
 * @property CustomerTicketType $type
 * @property string|null $customer_id
 * @property string $token_hash
 * @property array<string, mixed>|null $payload
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 */
final class CustomerAuthTicket extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'identity.customer_auth_tickets';

    protected $fillable = ['type', 'customer_id', 'token_hash', 'payload', 'expires_at'];

    protected function casts(): array
    {
        return [
            'type' => CustomerTicketType::class,
            'payload' => 'array',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function isUsable(): bool
    {
        return $this->used_at === null && $this->expires_at->isFuture();
    }
}
