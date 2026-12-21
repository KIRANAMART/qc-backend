<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Users;

use App\Modules\Identity\Domain\Enums\StaffStatus;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * GET /admin/v1/access/users: search by name, email or mobile, filter by status, newest first.
 * (Role and city/store filters arrive with roles and scope in IAM-B3.)
 */
final class ListStaffUsers
{
    /** @return LengthAwarePaginator<int, StaffUser> */
    public function __invoke(?string $search, ?StaffStatus $status, int $perPage): LengthAwarePaginator
    {
        return StaffUser::query()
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
