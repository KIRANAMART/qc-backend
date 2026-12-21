<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Users;

use App\Modules\Identity\Application\Access\AccessScope;
use App\Modules\Identity\Domain\Enums\ScopeLevel;
use App\Modules\Identity\Domain\Enums\StaffStatus;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * GET /admin/v1/access/users: search by name, email or mobile, filter by status and role, newest first.
 * Only users inside the viewer's scope: a city head sees staff of their cities (city or stores
 * scope), a store manager staff of their stores. Platform staff are visible to platform staff only.
 */
final class ListStaffUsers
{
    /** @return LengthAwarePaginator<int, StaffUser> */
    public function __invoke(AccessScope $viewer, ?string $search, ?StaffStatus $status, ?string $roleId, int $perPage): LengthAwarePaginator
    {
        return StaffUser::query()
            ->with('roles')
            ->when($viewer->level === ScopeLevel::City, fn (Builder $query) => $query
                ->whereIn('scope_level', [ScopeLevel::City->value, ScopeLevel::Stores->value])
                ->whereRaw('scope_city_ids <@ CAST(? AS jsonb)', [json_encode($viewer->cityIds)])
                ->whereRaw('jsonb_array_length(scope_city_ids) > 0'))
            ->when($viewer->level === ScopeLevel::Stores, fn (Builder $query) => $query
                ->where('scope_level', ScopeLevel::Stores->value)
                ->whereRaw('scope_store_ids <@ CAST(? AS jsonb)', [json_encode($viewer->storeIds)])
                ->whereRaw('jsonb_array_length(scope_store_ids) > 0'))
            ->when($roleId !== null, fn (Builder $query) => $query->whereHas('roles', fn (Builder $q) => $q->whereKey($roleId)))
            ->when($search !== null && $search !== '', function (Builder $query) use ($search): void {
                $term = '%'.addcslashes(mb_strtolower((string) $search), '%_\\').'%';
                $digits = preg_replace('/\D+/', '', (string) $search) ?? '';

                $query->where(function (Builder $q) use ($term, $digits): void {
                    $q->whereRaw('lower(name) like ?', [$term])
                        ->orWhereRaw('lower(email) like ?', [$term]);

                    if (strlen($digits) >= 4) {
                        $q->orWhere('phone', 'like', '%'.$digits.'%');
                    }
                });
            })
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
