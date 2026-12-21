<?php

declare(strict_types=1);

namespace App\Modules\Identity\Domain\Models;

use App\Modules\Identity\Application\Access\AccessScope;
use App\Modules\Identity\Application\Access\InStaffScope;
use App\Modules\Identity\Domain\Enums\ScopeLevel;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * One audit log line (append-only: never updated or deleted, KAN-161).
 *
 * @property string $id
 * @property string|null $actor_id null = System (jobs, webhooks)
 * @property string $module
 * @property string $action
 * @property string $subject_type
 * @property string $subject_id
 * @property array<string, mixed> $changes
 * @property string|null $reason
 * @property string|null $city_id
 * @property string|null $store_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $request_id
 * @property Carbon $created_at
 * @property-read StaffUser|null $actor
 */
final class AuditEntry extends Model implements InStaffScope
{
    use HasUlids;

    public const UPDATED_AT = null;

    protected $table = 'identity.audit_entries';

    protected $fillable = ['actor_id', 'module', 'action', 'subject_type', 'subject_id', 'changes', 'reason',
        'city_id', 'store_id', 'ip_address', 'user_agent', 'request_id'];

    protected static function booted(): void
    {
        $refuse = static fn (): never => throw new LogicException('Audit entries are append-only.');
        self::updating($refuse);
        self::deleting($refuse);
    }

    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StaffUser, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(StaffUser::class, 'actor_id');
    }

    /** No city = platform-wide entry (e.g. staff and roles): only platform staff see it. */
    public function accessScope(): AccessScope
    {
        return match (true) {
            $this->store_id !== null => new AccessScope(ScopeLevel::Stores, $this->city_id === null ? [] : [$this->city_id], [$this->store_id]),
            $this->city_id !== null => new AccessScope(ScopeLevel::City, [$this->city_id]),
            default => AccessScope::platform(),
        };
    }
}
