<?php

declare(strict_types=1);

use App\Modules\Inventory\Application\LowStock\FindsPiecesOnOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-500 / KAN-529: GET /admin/v1/inventory/low-stock.
 */

require_once __DIR__.'/../../Support/inventory.php';

uses(RefreshDatabase::class);

it('uses the reorder level: at it or below is low, above is not', function (): void {
    [$store, $second] = [priceStore(), priceStore()];
    stockWith($store, packOf(name: 'Above'), 6, 5);
    $at = stockWith($store, packOf(name: 'At level'), 5, 5);
    // 9 are there, but only 2 can be sold.
    $reserved = stockWith($store, packOf(name: 'Reserved'), 9, 5, reserved: 7);
    $out = stockWith($second, packOf(name: 'Sold out'), 0, 3);
    $noLevel = stockWith($store, packOf(name: 'No level'), 0);
    stockWith($store, packOf(name: 'No warning'), 1);
    stockWith($store, packOf(name: 'Hidden', fields: ['status' => 'hidden']), 0, 5);
    stockWith($store, packOf(name: 'Not kept'), 0, 5)->update(['kept' => false]);
    $staff = stockStaff('admin');

    $list = $staff->getJson(LOW_STOCK)->assertOk()->assertJsonPath('meta.status_counts', ['all' => 4, 'out' => 2, 'low' => 2, 'enough_ordered' => 0])->assertJsonPath('meta.without_level', 2);
    expect($list->json('data.*.stock_item.id'))->toBe([$out->id, $noLevel->id, $reserved->id, $at->id])
        ->and($list->json('data.*.status'))->toBe(['out', 'out', 'low', 'low'])
        ->and($list->json('data.*.suggested_order'))->toBe([6, null, 8, 5]);

    $ids = fn (string $query): array => $staff->getJson(LOW_STOCK."?{$query}")->assertOk()->json('data.*.stock_item.id');
    expect($ids("store_id={$second->id}"))->toBe([$out->id])->and($ids('status=low'))->toBe([$reserved->id, $at->id])->and($ids('search=sold'))->toBe([$out->id])
        ->and($ids("city_id={$store->city_id}&per_page=3&page=2"))->toBe([$at->id])->and($ids('city_id='.$at->id))->toBe([]);
});

it('counts what is on order', function (): void {
    $store = priceStore();
    [$atta, $bread] = [stockWith($store, packOf(name: 'Atta'), 2, 5), stockWith($store, packOf(name: 'Bread'), 0, 5)];
    app()->instance(FindsPiecesOnOrder::class, new class($store->id, [$atta->pack_size_id => 8, $bread->pack_size_id => 4]) implements FindsPiecesOnOrder
    {
        public function __construct(private string $store, private array $pieces) {}

        public function of(array $storeIds): array
        {
            return [$this->store => $this->pieces];
        }
    });
    $list = stockStaff('admin')->getJson(LOW_STOCK)->assertOk()->assertJsonPath('meta.status_counts', ['all' => 2, 'out' => 1, 'low' => 0, 'enough_ordered' => 1]);
    expect($list->json('data.*.status'))->toBe(['out', 'enough_ordered'])->and($list->json('data.*.on_order'))->toBe([4, 8])->and($list->json('data.*.suggested_order'))->toBe([6, 0]);
});
