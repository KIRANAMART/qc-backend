<?php

declare(strict_types=1);

use App\Support\Geo\GeoPoint;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/*
 * KAN-413 (CAT-B6.2): GET /customer/v1/catalog/search/suggestions and /popular
 */

require_once __DIR__.'/../../Support/shop.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-21 12:00', 'Asia/Kolkata'));
    config(['catalog.shop.range_seconds' => 0, 'stores.main_store' => '']);
    listingNumbers();
    storeGoods();
    $this->store = ourStore();
    $this->suggest = fn (string $text, ?GeoPoint $place = null): array => visitor($place ?? $this->store->location)
        ->getJson(SHOP.'/search/suggestions?'.http_build_query(['q' => $text]))->assertOk()->json('data');
    $this->popular = fn (?GeoPoint $place = null): array => visitor($place ?? $this->store->location)->getJson(SHOP.'/search/popular')->assertOk()->json('data.words');
});

function searched(string $words, int $visitors, int $daysAgo = 0): void
{
    DB::table('catalog.search_counts')->insert(['store_id' => test()->store->id, 'day' => now('Asia/Kolkata')->subDays($daysAgo)->toDateString(),
        'words' => $words, 'searches' => $visitors * 2, 'visitors' => $visitors]);
}

it('suggests words, a category and products from two letters', function (): void {
    onShelf($this->store, 'Toned Milk', shelf(), stock: 0);
    onShelf($this->store, 'Full Cream Milk', shelf());
    onShelf($this->store, 'Milk Powder', shelf('Powders'));
    onShelf($this->store, 'Millet Flour', shelf('Flours'));
    onShelf($this->store, 'Milkshake', shelf(), stock: 0);
    onShelf($this->store, 'Bread', shelf('Bread'));
    searchable();
    $found = ($this->suggest)('mil');

    expect(array_column($found['words'], 'text'))->toBe(['milk', 'millet', 'milk powder', 'millet flour'])
        ->and($found['did_you_mean'])->toBeFalse()
        ->and($found['category']['name'])->toBe('Milk')->and($found['category']['parent'])->toBeString()
        ->and(array_column($found['products'], 'name'))->toBe(['Millet Flour', 'Milk Powder', 'Full Cream Milk'])
        ->and($found['products'][0])->toMatchArray(['size_label' => '500 g', 'price_paise' => 4000, 'in_stock' => true])
        ->and(array_column(($this->suggest)('milk po')['words'], 'text'))->toBe(['milk powder'])
        ->and(array_column(($this->suggest)('mi')['words'], 'text'))->toContain('milk')
        ->and(array_column(($this->suggest)('toned')['products'], 'in_stock'))->toBe([false]);
});

it('takes words from one part of a name, not across a comma', function (): void {
    onShelf($this->store, 'Cow milk, long life pack', shelf());
    onShelf($this->store, 'Milk powder', shelf('Powders'));
    searchable();

    expect(array_column(($this->suggest)('milk')['words'], 'text'))->toBe(['milk', 'milk powder'])
        ->and(array_column(($this->suggest)('doodh')['products'], 'name'))->toBe(['Cow milk, long life pack', 'Milk powder']);
});

it('suggests the nearest words for a typing error', function (): void {
    onShelf($this->store, 'Tomato', shelf('Vegetables'));
    onShelf($this->store, 'Tomato Puree', shelf('Sauces'));
    searchable();

    foreach (['tomoto', 'tomot'] as $typed) {
        $found = ($this->suggest)($typed);
        expect($found['did_you_mean'])->toBeTrue()->and(array_column($found['words'], 'text'))->toBe(['tomato', 'tomato puree'])
            ->and(array_column($found['products'], 'name'))->toBe(['Tomato', 'Tomato Puree']);
    }
});

it('shows the Hindi word next to the English one', function (): void {
    onShelf($this->store, 'Potato', shelf('Vegetables'));
    onShelf($this->store, 'Sweet Potato', shelf('Vegetables'));
    searchable();

    foreach (['aloo', 'alo'] as $typed) {
        $found = ($this->suggest)($typed);
        expect($found['words'])->toBe([['text' => 'potato', 'meaning_of' => 'aloo']])->and(array_column($found['products'], 'name'))->toBe(['Potato']);
    }
});

it('suggests nothing that is not sold here or that we block', function (): void {
    onShelf(ourStore(['name' => 'Whitefield', 'location' => new GeoPoint(12.97, 77.75)]), 'Soy drink', shelf());
    onShelf($this->store, 'Ginger Beer', shelf('Drinks'));
    searchable();

    expect(($this->suggest)('soy'))->toMatchArray(['words' => [], 'category' => null, 'products' => []])
        ->and(($this->suggest)('dragon'))->toMatchArray(['words' => [], 'did_you_mean' => false])
        ->and(array_column(($this->suggest)('ging')['words'], 'text'))->toBe(['ginger']);
});

it('has its own limit', function (): void {
    config(['api.rate_limits.suggestions_per_minute' => 2, 'api.rate_limits.customer_per_minute' => 1]);
    ($this->suggest)('milk');
    ($this->suggest)('milk');
    visitor(null)->getJson(SHOP.'/search/suggestions?q=milk')->assertStatus(429)->assertHeader('Retry-After');
    // Typing did not use up the limit of the other pages.
    visitor(null)->getJson(SHOP.'/search?q=milk')->assertOk();
});

it('lists what many visitors search, filled up with our list', function (): void {
    foreach (['Milk', 'Bread', 'Dosa Batter', 'Kulfi', 'Beer', 'Old Jam'] as $name) {
        onShelf($this->store, $name, shelf('Food'));
    }
    onShelf($this->store, 'Curd', shelf('Food'), stock: 0);
    searchable();
    expect(($this->popular)())->toBe(['milk', 'bread']);

    searched('dosa batter', 15);
    searched('dosa batter', 10, 6);
    searched('bread', 30);
    searched('kulfi', 19);
    searched('beer', 90);
    searched('old jam', 90, 7);
    searched('pizza', 50);
    // Kept for an hour.
    expect(($this->popular)())->toBe(['milk', 'bread']);
    $this->travel(61)->minutes();
    expect(($this->popular)())->toBe(['bread', 'dosa batter', 'milk'])
        ->and(array_column(($this->suggest)('dos')['words'], 'text'))->toBe(['dosa batter', 'dosa']);
});
