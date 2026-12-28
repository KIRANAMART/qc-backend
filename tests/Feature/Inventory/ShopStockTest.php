<?php

declare(strict_types=1);

use App\Modules\Catalog\Contracts\StoreGoods\FindsStoreStock;
use App\Modules\Inventory\Application\Stock\FindStoreStock;
use App\Modules\Inventory\Domain\Models\StockItem;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-500: customers see and can order what is in our store, with the real stock and the real prices.
 */

require_once __DIR__.'/../../Support/quotes.php';
require_once __DIR__.'/../../Support/inventory.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Kolkata'));
    config(['catalog.shop.range_seconds' => 60, 'stores.main_store' => '']);
    realPrices();
    app()->bind(FindsStoreStock::class, FindStoreStock::class);
    $this->store = ourStore();
    $this->size = sold($this->store, 'Atta', 2000, 3000);
    $this->shelf = fn (): array => visitor($this->store->location)->getJson(SHOP."/categories/{$this->size->product->category->slug}/products")->assertOk()->json('data');
    $this->bill = fn (int $quantity): array => visitor($this->store->location)->postJson('/customer/v1/pricing/quotes', ['items' => [item($this->size, $quantity)]])->assertOk()->json('data');
});

it('shows a product as soon as goods come in, and as sold out when the last piece is gone', function (): void {
    expect(($this->shelf)())->toBe([])->and(($this->bill)(1)['can_order'])->toBeFalse();
    $item = stockWith($this->store, $this->size, 3);
    expect(array_column(($this->shelf)(), 'name'))->toBe(['Atta']);
    $before = ($this->shelf)();

    // The list is kept for a minute, but sold out doesn't wait for that.
    moveStock($item, -3);
    expect(($this->shelf)())->not->toBe($before);
    moveStock($item, 1);
    expect(($this->shelf)())->toBe($before);
});

it('sells only what is not reserved', function (): void {
    stockWith($this->store, $this->size, 5, reserved: 3);
    expect(($this->bill)(2)['can_order'])->toBeTrue()->and(($this->bill)(3)['can_order'])->toBeFalse();

    adjust(stockStaff('admin'), StockItem::query()->sole(), 'missing', 2)->assertCreated();
    expect(($this->bill)(1)['can_order'])->toBeFalse();
});
