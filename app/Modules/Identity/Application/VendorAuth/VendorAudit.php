<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Identity\Domain\Models\VendorUser;

/**
 * Audit entries for vendor users (shared audit log, KAN-161). The audit actor column holds staff ids, so a
 * vendor actor is written as "changed_by_vendor_user" in the changes; actor stays empty ("System").
 */
final class VendorAudit
{
    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(?VendorUser $actor, string $action, VendorUser $subject, array $before = [], array $after = [], ?string $reason = null): void
    {
        $after = [...$after, 'vendor_id' => $subject->vendor_id];
        if ($actor !== null) {
            $after['changed_by_vendor_user'] = $actor->id;
        }

        $this->audit->record('identity', $action, 'vendor_user', $subject->id, $before, $after, $reason);
    }
}
