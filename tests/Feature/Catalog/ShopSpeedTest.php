<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-372: the category page answers in under 200 ms (p95) on a store with 2,000 products of 2 sizes, 1,000 of them in
 * the open main category, plus 5 vendor shops with 200 products each.
 */

require_once __DIR__.'/../../Support/shop.php';

uses(RefreshDatabase::class);

it('answers a category page in under 200 ms, also when nothing is cached', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-21 12:00', 'Asia/Kolkata'));
    config(['stores.main_store' => '']);
    listingNumbers();
    storeGoods();
    $store = ourStore();
    fillShop($store);

    $open = function (array $query) use ($store): void {
        visitor($store->location)->getJson(SHOP.'/categories/main-1/products?'.http_build_query($query))->assertOk()->assertJsonCount(24, 'data');
    };
    $sorts = ['recommended', 'price_low', 'price_high', 'discount', 'newest'];
    $open([]);
    $usual = shopSpeed(0.95, 40, fn (int $i) => $open(['sort' => $sorts[$i % 5], 'page' => 1 + $i % 4]));
    // The first visitor of a minute. The median, so one hiccup of a busy CI machine does not fail the build.
    $first = shopSpeed(0.5, 11, function () use ($open): void {
        cache()->flush();
        $open([]);
    });

    expect($usual)->toBeLessThan(200.0)->and($first)->toBeLessThan(200.0);
});
