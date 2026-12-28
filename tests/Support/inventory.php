<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\LockStock;
use App\Modules\Inventory\Application\Stock\MovementSource;
use App\Modules\Inventory\Application\Stock\StockChange;
use App\Modules\Inventory\Contracts\Events\StockChanged;
use App\Modules\Inventory\Domain\Enums\MovementType;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Support\Outbox\OutboxMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/*
 * Helpers of the Inventory tests. Pieces always come in with a movement, as in real life.
 */

require_once __DIR__.'/pricing.php';

const STOCK = '/admin/v1/inventory/stock';

const LEVELS = '/admin/v1/inventory/stock/reorder-levels';

const ADJUSTMENTS = '/admin/v1/inventory/adjustments';

const MOVEMENTS = '/admin/v1/inventory/movements';

const LOW_STOCK = '/admin/v1/inventory/low-stock';

const COUNTS = '/admin/v1/inventory/counts';

/** A signed-in staff member. Several can take turns in one test: each request goes out with the own token. */
final class StockStaff
{
    public function __construct(private readonly string $token) {}

    public function signedIn(): TestCase
    {
        app('auth')->forgetGuards();

        return test()->withToken($this->token);
    }

    public function __call(string $method, array $arguments): TestResponse
    {
        return $this->signedIn()->{$method}(...$arguments);
    }
}

/** Like storeStaff(), with the scope read from the places: everywhere, some cities, or some stores. */
function stockStaff(string|array $role = 'admin', City|DarkStore|null $place = null, string $name = 'Ravi Kumar'): StockStaff
{
    $token = null;
    storeStaff($role, match (true) {
        $place instanceof City => 'city',
        $place instanceof DarkStore => 'stores',
        default => 'platform',
    }, $place instanceof City ? [$place->id] : [], $place instanceof DarkStore ? [$place->id] : [], $name);
    (function () use (&$token): void {
        $token = substr($this->defaultHeaders['Authorization'], 7);
    })->call(test()->target ?? test());

    return new StockStaff((string) $token);
}

/** A stock item with pieces from a goods receipt, some of them reserved for an order. */
function stockWith(DarkStore $store, ProductVariant $size, int $pieces = 10, ?int $level = null, int $reserved = 0): StockItem
{
    $item = StockItem::ours()->where('store_id', $store->id)->where('pack_size_id', $size->id)->first()
        ?? StockItem::factory()->create(['store_id' => $store->id, 'city_id' => $store->city_id, 'pack_size_id' => $size->id, 'product_id' => $size->product_id]);
    $item->update(['reorder_level' => $level]);
    if ($pieces !== 0) {
        moveStock($item, $pieces);
    }
    if ($reserved > 0) {
        reserveStock($item, $reserved);
    }

    return $item->refresh();
}

/** What a goods receipt does (KAN-501), and below 0 what packing an order does (KAN-503). */
function moveStock(StockItem $item, int $pieces): void
{
    DB::transaction(fn () => app(ChangeStock::class)([StockChange::move(app(LockStock::class)->one($item->id), $pieces,
        new MovementSource($pieces > 0 ? MovementType::Receive : MovementType::Sale, 'order', strtolower((string) Str::ulid()), 'QC-TEST-1'))]));
}

function reserveStock(StockItem $item, int $pieces): void
{
    DB::transaction(fn () => app(ChangeStock::class)([StockChange::reserve(app(LockStock::class)->one($item->id), $pieces)]));
}

/** What the panel "Adjust stock" sends. */
function adjustBody(StockItem $item, string $reason, int $pieces, array $fields = []): array
{
    return $fields + ['stock_item_id' => $item->id, 'reason' => $reason, 'quantity' => $pieces, 'seen_on_hand' => $item->refresh()->on_hand, 'idempotency_key' => (string) Str::uuid()];
}

function adjust(StockStaff $staff, StockItem $item, string $reason, int $pieces, array $fields = []): TestResponse
{
    return $staff->postJson(ADJUSTMENTS, adjustBody($item, $reason, $pieces, $fields));
}

/** @return array{0: int, 1: int} on hand and reserved */
function stockOf(StockItem $item): array
{
    $item->refresh();

    return [$item->on_hand, $item->reserved];
}

/** @return list<array<string, mixed>> all changes of all stock events, oldest first */
function stockEvents(): array
{
    return OutboxMessage::query()->where('type', StockChanged::TYPE)->orderBy('id')->get()->flatMap(fn (OutboxMessage $message): array => $message->payload['changes'])->values()->all();
}

/** Acceptance criterion 2: nothing below 0, and on hand is the sum of the ledger. */
function expectLedgerToMatch(): void
{
    expect(StockItem::query()->where('on_hand', '<', 0)->count())->toBe(0);
    test()->artisan('inventory:check-ledger')->assertSuccessful();
}

/** Starts a count of these pack sizes and gives its id. */
function startCount(StockStaff $staff, DarkStore $store, ProductVariant ...$sizes): string
{
    return $staff->postJson(COUNTS, ['store_id' => $store->id, 'scope' => 'products', 'pack_size_ids' => array_map(fn (ProductVariant $size): string => $size->id, array_values($sizes))])
        ->assertCreated()->json('data.id');
}

/** @return array<string, string> SKU => line id */
function countLines(StockStaff $staff, string $count): array
{
    return collect($staff->getJson(COUNTS."/{$count}/lines")->assertOk()->json('data'))->pluck('id', 'pack_size.sku')->all();
}

function countPieces(StockStaff $staff, string $count, ProductVariant $size, ?int $pieces, array $fields = []): TestResponse
{
    return $staff->putJson(COUNTS."/{$count}/lines/".countLines($staff, $count)[$size->sku], ['counted' => $pieces] + $fields);
}
