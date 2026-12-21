<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Audit;

use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Application\Access\SystemRoles;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Http\Resources\AuditEntryResource;
use Illuminate\Http\Request;

/**
 * @tags Audit log
 */
final class ShowAuditEntryController
{
    /**
     * Show an audit log entry.
     *
     * Entries outside your scope return 404. Needs permission access.audit.view.
     */
    public function __invoke(Request $request, AuditEntry $auditEntry, ResolvesStaffAccess $access): AuditEntryResource
    {
        /** @var StaffUser $viewer */
        $viewer = $request->user('staff');

        return new AuditEntryResource(
            $auditEntry->load('actor'),
            $access->for($viewer)->hasRole(SystemRoles::SUPER_ADMIN),
        );
    }
}
