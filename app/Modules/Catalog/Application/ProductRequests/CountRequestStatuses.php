<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Domain\Enums\ProductRequestStatus;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;

/** For the tabs: whatever the search and filters are. */
final class CountRequestStatuses
{
    /**
     * @param  string|null  $vendorId  null = of all vendors
     * @return array{waiting: int, approved: int, rejected: int, withdrawn: int, all: int}
     */
    public function __invoke(?string $vendorId = null): array
    {
        $counts = VendorProductRequest::query()->toBase()->when($vendorId !== null, fn ($query) => $query->where('vendor_id', $vendorId))
            ->selectRaw('status, count(*) as requests')->groupBy('status')->pluck('requests', 'status');
        $of = fn (ProductRequestStatus $status): int => (int) $counts->get($status->value, 0);

        return [
            'waiting' => $of(ProductRequestStatus::Waiting),
            'approved' => $of(ProductRequestStatus::Approved),
            'rejected' => $of(ProductRequestStatus::Rejected),
            'withdrawn' => $of(ProductRequestStatus::Withdrawn),
            'all' => (int) $counts->sum(),
        ];
    }
}
