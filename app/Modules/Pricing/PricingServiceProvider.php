<?php

declare(strict_types=1);

namespace App\Modules\Pricing;

use App\Modules\Catalog\Contracts\Listings\FindsListingPrices;
use App\Modules\Catalog\Contracts\Listings\FollowsListings;
use App\Modules\Catalog\Contracts\PackSizes\FollowsPackSizes;
use App\Modules\Catalog\Contracts\StoreGoods\FindsStorePrices;
use App\Modules\Pricing\Application\Cod\FindCashOnDelivery;
use App\Modules\Pricing\Application\Commission\FindCommissionRates;
use App\Modules\Pricing\Application\Coupons\GiveCouponBack;
use App\Modules\Pricing\Application\Coupons\TakeCoupon;
use App\Modules\Pricing\Application\Prices\FindBuyingCosts;
use App\Modules\Pricing\Application\Prices\FindStorePrices;
use App\Modules\Pricing\Application\Prices\FollowNewStores;
use App\Modules\Pricing\Application\Prices\FollowPackSizes;
use App\Modules\Pricing\Application\Prices\TakeInGoods;
use App\Modules\Pricing\Application\Quotes\KeepQuotes;
use App\Modules\Pricing\Application\Quotes\WorkOutQuote;
use App\Modules\Pricing\Application\VendorPrices\FindListingPrices;
use App\Modules\Pricing\Application\VendorPrices\FollowListings;
use App\Modules\Pricing\Contracts\Cod\FindsCashOnDelivery;
use App\Modules\Pricing\Contracts\Commission\FindsCommissionRates;
use App\Modules\Pricing\Contracts\Costs\FindsBuyingCosts;
use App\Modules\Pricing\Contracts\Costs\TakesInGoods;
use App\Modules\Pricing\Contracts\Coupons\ReleaseCoupon;
use App\Modules\Pricing\Contracts\Coupons\ReserveCoupon;
use App\Modules\Pricing\Contracts\Quotes\HoldsPrices;
use App\Modules\Pricing\Contracts\Quotes\QuotePrices;
use App\Modules\Pricing\Domain\Models\MrpRequest;
use App\Modules\Pricing\Domain\Models\PriceLimit;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Infrastructure\Console\CleanUpPricingCommand;
use App\Modules\Stores\Contracts\Stores\FollowsNewStores;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Route;

/** What things cost: store prices, vendor prices, price rules and the price history (KAN-441, docs/pricing.md); fees, commission and cash on delivery (KAN-442, docs/fees-and-commission.md); coupons (KAN-443, docs/coupons.md); the bill (KAN-444, docs/quotes.md). */
final class PricingServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // Instead of the stand-ins of the catalog.
        $this->app->bind(FindsStorePrices::class, FindStorePrices::class);
        $this->app->bind(FindsListingPrices::class, FindListingPrices::class);
        // For the value of stock (KAN-500).
        $this->app->bind(FindsBuyingCosts::class, FindBuyingCosts::class);
        $this->app->bind(TakesInGoods::class, TakeInGoods::class);
        // For Orders and checkout (KAN-442).
        $this->app->bind(FindsCommissionRates::class, FindCommissionRates::class);
        $this->app->bind(FindsCashOnDelivery::class, FindCashOnDelivery::class);
        // For Orders (KAN-443).
        $this->app->bind(ReserveCoupon::class, TakeCoupon::class);
        $this->app->bind(ReleaseCoupon::class, GiveCouponBack::class);
        // For Cart and Orders (KAN-444).
        $this->app->bind(QuotePrices::class, WorkOutQuote::class);
        $this->app->bind(HoldsPrices::class, KeepQuotes::class);
        // Told by the catalog and the stores in the transaction of their change.
        $this->app->tag([FollowPackSizes::class], FollowsPackSizes::class);
        $this->app->tag([FollowListings::class], FollowsListings::class);
        $this->app->tag([FollowNewStores::class], FollowsNewStores::class);
    }

    public function boot(): void
    {
        parent::boot();

        $id = '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}';
        Route::pattern('pack_size', $id);
        Route::pattern('vendor_id', $id);
        Route::pattern('city_id', $id);
        Route::pattern('listing', $id);
        Route::pattern('coupon', $id);
        Route::pattern('quote', $id);
        Route::pattern('price_rule', $id);
        Route::bind('price_rule', fn (string $value): PriceRule => PriceRule::query()->findOrFail(strtolower($value)));
        Route::pattern('price_limit', $id);
        Route::bind('price_limit', fn (string $value): PriceLimit => PriceLimit::query()->findOrFail(strtolower($value)));
        // By id or by the number staff see: MR-000031, PF-000031.
        Route::pattern('mrp_request', "{$id}|[Mm][Rr]-[0-9]{1,9}");
        Route::bind('mrp_request', fn (string $value): MrpRequest => MrpRequest::query()
            ->where(strlen($value) === 26 ? ['id' => strtolower($value)] : ['number' => (int) substr($value, 3)])
            ->firstOrFail());
        Route::pattern('price_file', "{$id}|[Pp][Ff]-[0-9]{1,9}");

        $this->commands([CleanUpPricingCommand::class]);
    }

    protected function moduleName(): string
    {
        return 'Pricing';
    }
}
