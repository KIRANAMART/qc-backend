<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\FindsVendorPeople;
use App\Modules\Partners\Application\Applications\DescribeApplication;
use App\Modules\Partners\Contracts\CountsOpenVendorOrders;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Stores\Contracts\Cities\FindsCities;
use Illuminate\Database\Eloquent\Relations\Relation;

/** Loads what the vendor page needs, fresh from the database. */
final class DescribeVendor
{
    private const HISTORY_LINES = 10;

    public function __construct(
        private readonly FindsCities $cities,
        private readonly FindsVendorPeople $people,
        private readonly CountsOpenVendorOrders $orders,
        private readonly CurrentStaffMember $staff,
    ) {}

    public function __invoke(Vendor $vendor): VendorDetail
    {
        $vendor = Vendor::query()
            ->withLocationCounts()
            ->with(['application', 'latestSuspension', 'events' => fn (Relation $events) => $events->limit(self::HISTORY_LINES)])
            ->findOrFail($vendor->id);

        return new VendorDetail(
            vendor: $vendor,
            city: $this->cities->byIds([$vendor->city_id])[$vendor->city_id] ?? null,
            owner: $this->people->ownerOf($vendor->id),
            openOrders: $this->orders->forVendor($vendor->id),
            // The people who checked these numbers in the application.
            showPrivate: $this->staff->can(DescribeApplication::DECIDE),
        );
    }
}
