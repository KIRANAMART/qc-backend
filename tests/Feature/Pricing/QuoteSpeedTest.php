<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Pricing\Domain\Models\Coupon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * KAN-480: the bill of 30 items answers in under 150 ms (p95), on a store with 2,000 products of 2 sizes and 5 vendor shops.
 */

require_once __DIR__.'/../../Support/quotes.php';

uses(RefreshDatabase::class);

/** Saves the made-up prices of fillShop() as real ones, each with three lines of history in the last 40 days. */
function savePricesOfShop(): void
{
    $sizes = ProductVariant::query()->get(['id', 'product_id', 'mrp_paise'])->keyBy('id');
    $id = fn (): string => strtolower((string) Str::ulid());
    $times = ['created_at' => now(), 'updated_at' => now()];
    $own = $vendors = $history = [];
    $line = function (array $seller, ProductVariant $size, int $price) use (&$history, $id): void {
        foreach ([40 => 10, 20 => 5, 5 => 0] as $days => $more) {
            $history[] = ['id' => $id(), 'store_id' => null, 'listing_id' => null, 'vendor_id' => null, ...$seller, 'product_id' => $size->product_id, 'pack_size_id' => $size->id,
                'new_price_paise' => $price + $more, 'mrp_paise' => $size->mrp_paise, 'source' => 'hand', 'changed_at' => now()->subDays($days)];
        }
    };
    foreach (storeGoods()->prices as $storeId => $prices) {
        foreach ($prices as $sizeId => $price) {
            $price = min($price, $sizes[$sizeId]->mrp_paise);
            $own[] = ['id' => $id(), 'store_id' => $storeId, 'pack_size_id' => $sizeId, 'product_id' => $sizes[$sizeId]->product_id, 'price_paise' => $price,
                'origin' => 'hand', 'mrp_paise' => $sizes[$sizeId]->mrp_paise, 'started_at' => now()->subDays(5), ...$times];
            $line(['store_id' => $storeId], $sizes[$sizeId], $price);
        }
    }
    foreach (VendorListing::query()->get() as $listing) {
        $size = $sizes[$listing->variant_id];
        $vendors[] = ['id' => $id(), 'listing_id' => $listing->id, 'vendor_id' => $listing->vendor_id, 'pack_size_id' => $size->id, 'product_id' => $size->product_id,
            'price_paise' => 4000, 'mrp_paise' => $size->mrp_paise, 'started_at' => now()->subDays(5), ...$times];
        $line(['listing_id' => $listing->id, 'vendor_id' => $listing->vendor_id], $size, 4000);
    }
    foreach (['store_prices' => $own, 'vendor_prices' => $vendors, 'price_history' => $history] as $table => $rows) {
        foreach (array_chunk($rows, 1000) as $some) {
            DB::table("pricing.{$table}")->insert($some);
        }
    }
    DB::statement('analyze');
}

it('answers the bill of 30 items in under 150 ms, and the prices of 100 pack sizes in under 200 ms', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Kolkata'));
    config(['stores.main_store' => '', 'api.rate_limits.customer_per_minute' => 1000]);
    listingNumbers();
    storeGoods();
    $store = ourStore();
    fillShop($store);
    savePricesOfShop();
    realPrices();
    Coupon::factory()->percent(20, 10000)->create(['code' => 'FRESH20']);

    $ours = ProductVariant::query()->where('position', 2)->orderBy('id')->limit(420)->get();
    $theirs = VendorListing::query()->orderBy('id')->limit(200)->get();
    $cart = fn (int $i): array => [
        ...$ours->slice($i * 5, 25)->map(fn (ProductVariant $size): array => item($size, 2, more: ['seen_price_paise' => 8100]))->values()->all(),
        ...$theirs->slice($i * 5, 5)->map(fn (VendorListing $listing): array => ['pack_size_id' => $listing->variant_id, 'listing_id' => $listing->id, 'quantity' => 1])->values()->all(),
    ];
    $quote = fn (int $i) => visitor($store->location)->postJson(QUOTES, ['items' => $cart($i), 'coupon_code' => 'FRESH20', 'seen_fees' => firstFees()->toArray(), 'keep_prices' => true])->assertOk();
    $first = $quote(0)->assertJsonCount(30, 'data.lines')->assertJsonPath('data.can_order', true);
    expect($first->json('data.bill.item_total_paise'))->toBe(25 * 16000 + 5 * 4000)->and($first->json('data.kept.id'))->toBeString();

    $usual = shopSpeed(0.95, 40, fn (int $i) => $quote($i));
    // The first bill of a minute. The median, so one hiccup of a busy CI machine does not fail the build.
    $cold = shopSpeed(0.5, 11, function (int $i) use ($quote): void {
        cache()->flush();
        $quote($i);
    });
    $prices = shopSpeed(0.95, 40, fn (int $i) => visitor($store->location)
        ->getJson(SHOP_PRICES.'?'.http_build_query(['pack_size_ids' => $ours->slice($i * 5, 100)->pluck('id')->all()]))->assertOk()->assertJsonCount(100, 'data'));
    if (getenv('SHOW_SPEED')) {
        fwrite(STDERR, sprintf("bill %.0f ms, empty cache %.0f ms, prices %.0f ms\n", $usual, $cold, $prices));
    }

    expect($usual)->toBeLessThan(150.0)->and($cold)->toBeLessThan(150.0)->and($prices)->toBeLessThan(200.0);
});
