<?php

declare(strict_types=1);

use App\Modules\Catalog\Contracts\Listings\FindsListingStock;
use App\Modules\Catalog\Contracts\StoreGoods\FindsStoreStock;
use App\Modules\Inventory\Application\Stock\FindStoreStock;
use App\Modules\Inventory\Application\VendorStock\FindListingStock;
use App\Modules\Inventory\Contracts\Stock\ReserveStock;
use App\Modules\Inventory\Contracts\Stock\StockLine;
use App\Modules\Inventory\Contracts\Stock\StockOrder;
use App\Modules\Inventory\Contracts\Stock\StockRefused;
use App\Modules\Inventory\Contracts\Stock\StockReservation as Reserved;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\Models\StockReservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * Helpers of the tests for reservations, availability and "Notify me" (KAN-503). Orders (KAN-86) are not there yet, so the tests
 * place them through the contracts.
 */

require_once __DIR__.'/quotes.php';
require_once __DIR__.'/vendor-stock.php';

const AVAILABILITY = '/customer/v1/inventory/availability';

const MY_ALERTS = '/customer/v1/inventory/stock-alerts';

/** Real prices and the real stock of our stores and of vendors. */
function realStock(): void
{
    realPrices();
    app()->bind(FindsStoreStock::class, FindStoreStock::class);
    app()->bind(FindsListingStock::class, FindListingStock::class);
}

function pieces(StockItem $item, int $quantity): StockLine
{
    return new StockLine($item->pack_size_id, $item->listing_id, $item->store_id, $quantity);
}

function newOrder(StockLine ...$lines): StockOrder
{
    return orderOf(strtolower((string) Str::ulid()), ...$lines);
}

function orderOf(string $customerId, StockLine ...$lines): StockOrder
{
    return new StockOrder(strtolower((string) Str::ulid()), 'KM-2612-'.random_int(100000, 999999), $customerId, array_values($lines));
}

function reserve(StockOrder $order): Reserved
{
    return DB::transaction(fn (): Reserved => app(ReserveStock::class)->reserve($order));
}

/** @return list<array{wanted: int, left: int, reason: string}> the short lines; empty when the order was reserved */
function shortLines(StockOrder $order): array
{
    try {
        reserve($order);

        return [];
    } catch (StockRefused $refused) {
        return array_map(fn (array $line): array => array_intersect_key($line, ['wanted' => 1, 'left' => 1, 'reason' => 1]), $refused->extensions()['lines']);
    }
}

function reservationOf(StockOrder $order): StockReservation
{
    return StockReservation::query()->where('order_id', $order->orderId)->sole();
}
