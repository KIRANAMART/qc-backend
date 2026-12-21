<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One audit log line (append-only: never updated or deleted).
 *
 * @property string $id
 * @property string|null $actor_id
 * @property string $action
 * @property string $subject_type
 * @property string $subject_id
 * @property array<string, array{from: mixed, to: mixed}> $changes
 * @property string|null $reason
 * @property string|null $ip_address
 * @property string|null $request_id
 * @property Carbon $created_at
 */
final class AuditEntry extends Model
{
    use HasUlids;

    public const UPDATED_AT = null;

    protected $table = 'identity.audit_entries';

    protected $fillable = ['actor_id', 'action', 'subject_type', 'subject_id', 'changes', 'reason', 'ip_address', 'request_id'];

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
