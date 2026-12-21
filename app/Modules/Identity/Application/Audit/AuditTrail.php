<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Audit;

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Request;

/**
 * Writes the audit log (IAM-W4 defaults: append-only, secrets never stored).
 * Call it inside the same DB transaction as the change it records.
 */
final class AuditTrail
{
    /**
     * @param  array<string, array{from: mixed, to: mixed}>  $changes
     */
    public function record(
        ?StaffUser $actor,
        string $action,
        string $subjectType,
        string $subjectId,
        array $changes = [],
        ?string $reason = null,
    ): AuditEntry {
        $requestId = Context::get('request_id');

        return AuditEntry::query()->create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'changes' => $changes,
            'reason' => $reason,
            'ip_address' => Request::ip(),
            'request_id' => is_string($requestId) ? $requestId : null,
        ]);
    }
}
