<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Commission;

use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Modules\Partners\Contracts\VendorShop;
use App\Modules\Pricing\Domain\Models\CommissionRate;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;

/** GET /admin/v1/pricing/commission/vendor-rates: vendors with their own rate, A to Z. */
final class ListVendorRates
{
    public function __construct(private readonly FindsVendorShops $vendors) {}

    /**
     * @param  string|null  $words  shop name or number (VN-000012)
     * @return LengthAwarePaginator<int, VendorRateView>
     */
    public function __invoke(?string $words, ?string $cityId, int $page, int $perPage): LengthAwarePaginator
    {
        $default = CommissionRate::query()->whereNull('vendor_id')->firstOrFail();
        $rates = CommissionRate::query()->whereNotNull('vendor_id')->get()->keyBy('vendor_id');
        // Only vendors with a special agreement, so they are few; the names belong to another module.
        $shops = collect($this->vendors->byIds(array_values($rates->map(fn (CommissionRate $rate): string => (string) $rate->vendor_id)->all())))
            ->when($cityId !== null, fn ($all) => $all->where('cityId', $cityId))
            ->when($words !== null, fn ($all) => $all->filter(fn (VendorShop $shop): bool => mb_stripos("{$shop->name} {$shop->number}", (string) $words) !== false))
            ->sortBy(fn (VendorShop $shop): string => mb_strtolower($shop->name).$shop->id)->values();

        return new LengthAwarePaginator($shops->forPage($page, $perPage)->values()->map(fn (VendorShop $shop): VendorRateView => new VendorRateView($shop, $rates[$shop->id], $default)), $shops->count(), $perPage, $page);
    }

    public function one(string $vendorId): VendorRateView
    {
        return new VendorRateView(
            $this->vendors->byIds([$vendorId])[$vendorId] ?? throw new ModelNotFoundException,
            CommissionRate::query()->where('vendor_id', $vendorId)->first(),
            CommissionRate::query()->whereNull('vendor_id')->firstOrFail(),
        );
    }
}
