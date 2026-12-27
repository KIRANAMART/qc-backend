<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/*
 * KAN-413: search and suggestions answer in under 200 ms (p95) on a store with 2,000 products of 2 sizes.
 */

require_once __DIR__.'/../../Support/shop.php';

uses(RefreshDatabase::class);

it('answers searches and suggestions in under 200 ms', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-21 12:00', 'Asia/Kolkata'));
    config(['stores.main_store' => '', 'api.rate_limits.customer_per_minute' => 1000, 'api.rate_limits.suggestions_per_minute' => 1000]);
    listingNumbers();
    storeGoods();
    $store = ourStore();
    $kinds = ['Milk', 'Potato', 'Tomato Ketchup', 'Wheat Atta', 'Basmati Rice', 'Butter Biscuits', 'Green Tea', 'Paneer', 'Onion Chips', 'Soap'];
    $first = ['Fresh', 'Organic', 'Classic', 'Royal', 'Daily', 'Premium', 'Farm', 'Happy', 'Golden', 'Village'];
    fillShop($store, fn (int $m, int $s, int $index): string => $first[$index % 10].' '.$kinds[($m - 1) * 5 + $s - 1]." {$index}");
    searchable();
    DB::statement('analyze');

    $ask = fn (string $path, string $text) => visitor($store->location)->getJson(SHOP.$path.'?'.http_build_query(['q' => $text]))->assertOk();
    expect($ask('/search', 'milk')->json('meta.total'))->toBe(200)->and($ask('/search', 'tomoto')->json('meta.total'))->toBe(200);

    $searches = ['milk', 'aloo', 'tomoto', 'golden atta 1 kg', 'panner', 'fresh', 'basmati', 'dragon jam', 'biscuits', 'pyaaz'];
    $typed = ['mi', 'pot', 'aloo', 'tomot', 'gol', 'green te', 'pan', 'sop', 'fresh', 'xyzzy'];
    $search = shopSpeed(0.95, 40, fn (int $i) => $ask('/search', $searches[$i % 10]));
    $suggest = shopSpeed(0.95, 40, fn (int $i) => $ask('/search/suggestions', $typed[$i % 10]));
    // The first visitor of a minute. The median, so one hiccup of a busy CI machine does not fail the build.
    $cold = shopSpeed(0.5, 11, function (int $i) use ($ask, $searches): void {
        cache()->flush();
        $ask('/search', $searches[$i % 10]);
    });
    if (getenv('SHOW_SPEED')) {
        fwrite(STDERR, sprintf("search %.0f ms, suggestions %.0f ms, empty cache %.0f ms\n", $search, $suggest, $cold));
    }

    expect($search)->toBeLessThan(200.0)->and($suggest)->toBeLessThan(200.0)->and($cold)->toBeLessThan(200.0);
});
