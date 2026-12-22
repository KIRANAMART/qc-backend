<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Profile;

use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Identity\Contracts\FindsVendorPeople;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Stores\Contracts\Cities\FindsCities;

/** GET /vendor/v1/partners/profile, fresh from the database. */
final class DescribeOwnProfile
{
    public function __construct(
        private readonly FindsCities $cities,
        private readonly FindsVendorPeople $people,
        private readonly CurrentVendorUser $user,
    ) {}

    public function __invoke(Vendor $vendor): OwnProfile
    {
        $vendor = Vendor::query()->withLocationCounts()->findOrFail($vendor->id);

        return new OwnProfile(
            vendor: $vendor,
            city: $this->cities->byIds([$vendor->city_id])[$vendor->city_id] ?? null,
            owner: $this->people->ownerOf($vendor->id),
            showOwnerDetails: $this->user->can('profile.manage'),
        );
    }
}
