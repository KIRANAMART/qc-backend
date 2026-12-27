<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\MrpRequests;

use App\Modules\Pricing\Domain\Enums\MrpRequestStatus;
use App\Modules\Pricing\Domain\Models\MrpRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/** Waiting ones oldest first, decided ones newest first. */
final class ListMrpRequests
{
    /** @return LengthAwarePaginator<int, MrpRequest> */
    public function __invoke(MrpRequestStatus $status, ?string $vendorId, int $perPage): LengthAwarePaginator
    {
        return MrpRequest::query()->where('status', $status)
            ->when($vendorId !== null, fn (Builder $query) => $query->where('vendor_id', $vendorId))
            ->orderBy($status === MrpRequestStatus::Waiting ? 'created_at' : 'decided_at', $status === MrpRequestStatus::Waiting ? 'asc' : 'desc')->orderBy('number')
            ->paginate($perPage)->withQueryString();
    }
}
