<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Audit;

use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Request;

/**
 * Writes the audit log (IAM-W4 defaults: append-only, secrets never stored).
 * Other modules use it through the RecordAudit contract; Identity uses change() with a staff actor.
 * Call it inside the same DB transaction as the change it records.
 */
final class AuditTrail implements RecordAudit
{
    public function record(
        string $module,
        string $action,
        string $entityType,
        string $entityId,
        array $before = [],
        array $after = [],
        ?string $reason = null,
        ?string $actorId = null,
        ?string $cityId = null,
        ?string $storeId = null,
    ): string {
        $actor = Auth::guard('staff')->user();

        return $this->write(
            module: $module,
            action: $action,
            subjectType: $entityType,
            subjectId: $entityId,
            changes: self::diff($before, $after),
            reason: $reason,
            actorId: $actorId ?? ($actor instanceof StaffUser ? $actor->id : null),
            cityId: $cityId,
            storeId: $storeId,
        )->id;
    }

    /**
     * Identity's own writes (users, roles, sign-in), already shaped as field => {from, to}.
     *
     * @param  array<string, array{from: mixed, to: mixed}>  $changes
     */
    public function change(
        ?StaffUser $actor,
        string $action,
        string $subjectType,
        string $subjectId,
        array $changes = [],
        ?string $reason = null,
    ): AuditEntry {
        return $this->write('identity', $action, $subjectType, $subjectId, $changes, $reason, $actor?->id);
    }

    /**
     * Only the fields that changed, as field => {from, to}.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{from: mixed, to: mixed}>
     */
    public static function diff(array $before, array $after): array
    {
        $changes = [];
        foreach (array_unique([...array_keys($before), ...array_keys($after)]) as $field) {
            $from = $before[$field] ?? null;
            $to = $after[$field] ?? null;

            if ($from !== $to) {
                $changes[(string) $field] = ['from' => $from, 'to' => $to];
            }
        }

        return $changes;
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function write(
        string $module,
        string $action,
        string $subjectType,
        string $subjectId,
        array $changes,
        ?string $reason,
        ?string $actorId,
        ?string $cityId = null,
        ?string $storeId = null,
    ): AuditEntry {
        $requestId = Context::get('request_id');
        $userAgent = Request::userAgent();

        return AuditEntry::query()->create([
            'actor_id' => $actorId,
            'module' => $module,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'changes' => AuditRedactor::redact($changes),
            'reason' => $reason === null ? null : AuditRedactor::scrub($reason),
            'city_id' => $cityId,
            'store_id' => $storeId,
            'ip_address' => Request::ip(),
            'user_agent' => is_string($userAgent) ? mb_substr($userAgent, 0, 255) : null,
            'request_id' => is_string($requestId) ? $requestId : null,
        ]);
    }
}
