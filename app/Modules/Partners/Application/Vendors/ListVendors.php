<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Identity\Contracts\FindsVendorPeople;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Stores\Contracts\Cities\FindsCities;
use App\Support\Phone\IndianMobile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** GET /admin/v1/partners/vendors: only the cities in the staff member's scope, A to Z by default. */
final class ListVendors
{
    public function __construct(
        private readonly CurrentStaffScope $scope,
        private readonly FindsCities $cities,
        private readonly FindsVendorPeople $people,
    ) {}

    /** @return LengthAwarePaginator<int, VendorRow> */
    public function __invoke(VendorFilters $filters): LengthAwarePaginator
    {
        $cityIds = $this->scope->cityIds();
        $direction = $filters->descending ? 'desc' : 'asc';

        $page = Vendor::query()
            ->withLocationCounts()
            ->with('latestSuspension')
            ->when($cityIds !== null, fn (Builder $query) => $query->whereIn('city_id', $cityIds))
            ->when($filters->cityId !== null, fn (Builder $query) => $query->where('city_id', $filters->cityId))
            ->when($filters->deliveryMode !== null, fn (Builder $query) => $query->where('delivery_mode', $filters->deliveryMode))
            ->when($filters->status !== null, fn (Builder $query) => $query->where('status', $filters->status))
            ->when($filters->search !== null, fn (Builder $query) => $query->where(
                fn (Builder $any) => $this->search($any, (string) $filters->search)))
            ->when($filters->sort === 'locations', fn (Builder $query) => $query->orderBy('locations_count', $direction))
            ->when($filters->sort === 'joined', fn (Builder $query) => $query->orderBy('approved_at', $direction))
            ->orderByRaw('lower(shop_name) '.($filters->sort === 'name' ? $direction : 'asc'))
            ->orderBy('id')
            ->paginate($filters->perPage)
            ->withQueryString();

        /** @var list<Vendor> $vendors */
        $vendors = array_values($page->items());
        $cities = $this->cities->byIds(array_values(array_unique(array_map(fn (Vendor $vendor): string => $vendor->city_id, $vendors))));

        return $page->setCollection(collect($vendors)->map(
            fn (Vendor $vendor): VendorRow => new VendorRow($vendor, $cities[$vendor->city_id] ?? null)));
    }

    /**
     * Part of the shop or legal name, the vendor number (VN-000012 or 12), or the full mobile of the owner.
     *
     * @param  Builder<Vendor>  $query
     */
    private function search(Builder $query, string $search): void
    {
        $term = '%'.addcslashes(mb_strtolower($search), '%_\\').'%';
        $query->whereRaw('lower(shop_name) like ?', [$term])->orWhereRaw('lower(legal_name) like ?', [$term]);

        if (preg_match('/\A(?:vn-?)?0*(\d{1,9})\z/i', $search, $number) === 1) {
            $query->orWhere('number', (int) $number[1]);
        }

        $phone = IndianMobile::normalise($search);
        $vendorId = $phone === null ? null : $this->people->vendorIdOfOwner($phone);
        if ($vendorId !== null) {
            $query->orWhere($query->getModel()->getQualifiedKeyName(), $vendorId);
        }
    }
}
