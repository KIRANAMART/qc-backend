<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Audit;

use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Application\Access\SystemRoles;
use App\Modules\Identity\Application\Audit\ListAuditEntries;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Http\Requests\Admin\Audit\ListAuditEntriesRequest;
use App\Modules\Identity\Http\Resources\AuditEntryResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Audit log
 */
final class ListAuditEntriesController
{
    /**
     * List audit log entries.
     *
     * Newest first, 50 per page (max 100) with cursor paging (`meta.next_cursor`). Window: last 7 days
     * by default, at most 90 days per query. Filter by actor (`system` for jobs), module, action
     * (`auth.*` for a prefix), subject, city or store. Only entries inside your scope are listed;
     * email and mobile are masked unless you are a super admin. Needs permission access.audit.view.
     */
    public function __invoke(ListAuditEntriesRequest $request, ListAuditEntries $list, ResolvesStaffAccess $access): AnonymousResourceCollection
    {
        /** @var StaffUser $viewer */
        $viewer = $request->user('staff');
        $staffAccess = $access->for($viewer);
        $showPersonalData = $staffAccess->hasRole(SystemRoles::SUPER_ADMIN);

        $page = $list($staffAccess->scope(), $request->filters(), (int) ($request->validated('per_page') ?? 50));

        return AuditEntryResource::collection(
            $page->through(fn (AuditEntry $entry): AuditEntryResource => new AuditEntryResource($entry, $showPersonalData)),
        );
    }
}
