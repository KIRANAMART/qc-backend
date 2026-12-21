<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Audit;

use App\Modules\Identity\Application\Access\AccessScope;
use App\Modules\Identity\Domain\Enums\ScopeLevel;
use App\Modules\Identity\Domain\Models\AuditEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\CursorPaginator;

/**
 * GET /admin/v1/access/audit-log: newest first, cursor paging, one time window (IAM-W4 defaults:
 * last 7 days when no dates, at most 90 days per query). Only entries inside the viewer's scope:
 * platform staff see all, a city head entries of their cities (and their stores), a store manager
 * entries of their stores. Entries without a city (staff, roles, sign-in) are platform-only.
 */
final class ListAuditEntries
{
    /** @return CursorPaginator<int, AuditEntry> */
    public function __invoke(AccessScope $viewer, AuditFilters $filters, int $perPage): CursorPaginator
    {
        return AuditEntry::query()
            ->with('actor')
            ->whereBetween('created_at', [$filters->from, $filters->to])
            ->when($viewer->level === ScopeLevel::City, fn (Builder $query) => $query->whereIn('city_id', $viewer->cityIds))
            ->when($viewer->level === ScopeLevel::Stores, fn (Builder $query) => $query->whereIn('store_id', $viewer->storeIds))
            ->when($filters->actorId !== null, fn (Builder $query) => $query->where('actor_id', $filters->actorId))
            ->when($filters->system, fn (Builder $query) => $query->whereNull('actor_id'))
            ->when($filters->module !== null, fn (Builder $query) => $query->where('module', $filters->module))
            ->when($filters->action !== null, fn (Builder $query) => str_ends_with((string) $filters->action, '.*')
                ? $query->where('action', 'like', addcslashes(substr((string) $filters->action, 0, -1), '%_\\').'%')
                : $query->where('action', $filters->action))
            ->when($filters->subjectType !== null, fn (Builder $query) => $query->where('subject_type', $filters->subjectType))
            ->when($filters->subjectId !== null, fn (Builder $query) => $query->where('subject_id', $filters->subjectId))
            ->when($filters->cityId !== null, fn (Builder $query) => $query->where('city_id', $filters->cityId))
            ->when($filters->storeId !== null, fn (Builder $query) => $query->where('store_id', $filters->storeId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate($perPage)
            ->withQueryString();
    }
}
