<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Pricing\Contracts\Quotes\CartItem;
use App\Modules\Pricing\Contracts\Quotes\CartToQuote;
use App\Modules\Pricing\Contracts\Quotes\HeldQuoteEnded;
use App\Modules\Pricing\Contracts\Quotes\HoldsPrices;
use App\Modules\Pricing\Contracts\Quotes\QuotePrices;
use App\Modules\Pricing\Domain\Models\Coupon;
use App\Modules\Stores\Contracts\Serviceability\ChecksServiceability;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-481: the prices of the checkout are kept for 10 minutes.
 */

require_once __DIR__.'/../../Support/quotes.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Kolkata'));
    realPrices();
    $this->store = ourStore();
    $this->milk = sold($this->store, 'Milk', 30000, 33000);
    Coupon::factory()->create(['code' => 'SAVE50', 'amount_paise' => 5000, 'min_order_paise' => 29900]);
    $this->neha = Customer::factory()->create();
    $this->start = fn (?Customer $customer = null): array => ($customer === null ? guest() : signedInShopper($customer))
        ->withHeaders(['X-Delivery-Location' => "{$this->store->location->latitude},{$this->store->location->longitude}"])
        ->postJson(QUOTES, ['items' => [item($this->milk, 2)], 'coupon_code' => 'SAVE50', 'keep_prices' => true])->assertOk()->json('data');
});

it('keeps the bill for 10 minutes, whatever staff change', function (): void {
    $made = ($this->start)($this->neha);
    expect($made['kept']['expires_at'])->toBe(now()->addMinutes(10)->format(DATE_ATOM));

    changedTo($this->store, $this->milk, 32000);
    Coupon::query()->update(['switched_off_at' => now()]);
    $this->travel(599)->seconds();
    $kept = signedInShopper($this->neha)->getJson(QUOTES.'/'.strtoupper($made['kept']['id']))->assertOk()->json('data');

    expect($kept)->toBe([...$made, 'store_name' => null])->and($kept['bill']['to_pay_paise'])->toBe(55500);

    $this->travel(1)->seconds();
    signedInShopper($this->neha)->getJson(QUOTES."/{$made['kept']['id']}")->assertStatus(409)
        ->assertHeader('Content-Type', 'application/problem+json')->assertJsonPath('code', 'PRICE_QUOTE_EXPIRED');
});

it('belongs to the customer who made it', function (): void {
    $made = ($this->start)($this->neha);
    $ofGuest = ($this->start)();

    signedInShopper(Customer::factory()->create())->getJson(QUOTES."/{$made['kept']['id']}")->assertStatus(409);
    guest()->getJson(QUOTES."/{$made['kept']['id']}")->assertStatus(409);
    guest()->getJson(QUOTES."/{$ofGuest['kept']['id']}")->assertOk();
    // After login the limits of the coupon must be checked again.
    signedInShopper($this->neha)->getJson(QUOTES."/{$ofGuest['kept']['id']}")->assertStatus(409);
    guest()->getJson(QUOTES.'/01kdhqvz0000000000000000aa')->assertStatus(409);
    guest()->getJson(QUOTES.'/nonsense')->assertStatus(404);
});

it('gives other modules the same bill through the contracts', function (): void {
    $place = app(ChecksServiceability::class)->at($this->store->location->latitude, $this->store->location->longitude);
    $quote = app(QuotePrices::class)->quote(new CartToQuote([new CartItem($this->milk->id, null, 2)], $place, true, 'SAVE50', $this->neha->id));
    $held = app(HoldsPrices::class)->hold($quote, $this->neha->id);

    expect(app(HoldsPrices::class)->find($held->id, $this->neha->id))->toEqual($held)
        ->and($held->quote->storeId)->toBe($this->store->id)->and($held->quote->cityId)->toBe($this->store->city_id)->and($held->quote->feesGstPercent)->toBe(18)
        ->and($held->quote->lines[0]->storeId)->toBe($this->store->id)
        ->and(fn () => app(HoldsPrices::class)->find($held->id, null))->toThrow(HeldQuoteEnded::class)
        ->and(fn () => app(HoldsPrices::class)->hold(app(QuotePrices::class)->quote(new CartToQuote([], $place, true)), null))->toThrow(LogicException::class)
        ->and(fn () => new CartToQuote([new CartItem($this->milk->id, null, 2), new CartItem($this->milk->id, null, 1)], $place, true))->toThrow(InvalidArgumentException::class);
});
