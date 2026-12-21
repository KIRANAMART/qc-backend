<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorStaff;

use App\Modules\Identity\Domain\Enums\VendorRole;
use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * GET /vendor/v1/access/staff: staff of the signed-in user's own vendor only (vendor id from the token).
 * Search by name, mobile or email; filter by role and status; owner first, then newest first.
 */
final class ListVendorStaff
{
    /** @return LengthAwarePaginator<int, VendorUser> */
    public function __invoke(string $vendorId, ?string $search, ?VendorUserStatus $status, ?VendorRole $role, int $perPage): LengthAwarePaginator
    {
        return VendorUser::query()
            ->where('vendor_id', $vendorId)
            ->when($role !== null, fn (Builder $query) => $query->where('role', $role))
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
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
            ->orderByRaw("CASE WHEN role = 'owner' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
