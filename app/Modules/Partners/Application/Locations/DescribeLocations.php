<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Locations;

use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Partners\Application\Vendors\ListVendorLocations;
use App\Modules\Partners\Contracts\CountsOpenVendorOrders;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use Illuminate\Support\Collection;

/** Loads what the locations list and form need, fresh from the database. */
final class DescribeLocations
{
    public function __construct(
        private readonly ListVendorLocations $list,
        private readonly CountsOpenVendorOrders $orders,
        private readonly CurrentVendorUser $user,
    ) {}

    /** @return Collection<int, LocationView> all of them, A to Z */
    public function all(Vendor $vendor): Collection
    {
        return $this->describe($vendor, ($this->list)($vendor)->toBase());
    }

    public function one(VendorLocation $location): LocationView
    {
        $location = VendorLocation::query()->with(['vendor', 'currentClosures'])->findOrFail($location->id);

        return $this->describe($location->vendor, collect([$location]))->firstOrFail();
    }

    /**
     * @param  Collection<int, VendorLocation>  $locations
     * @return Collection<int, LocationView>
     */
    private function describe(Vendor $vendor, Collection $locations): Collection
    {
        $openOrders = $this->orders->byLocation($vendor->id);
        $me = $this->user->id();

        return $locations->map(fn (VendorLocation $location): LocationView => new LocationView(
            location: $location,
            takesOrders: $vendor->delivery_mode->usesOwnLocations(),
            openOrders: $openOrders[$location->id] ?? 0,
            switchedByMe: $me !== null && $location->switched_by_id === $me,
        ));
    }
}
