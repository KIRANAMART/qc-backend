<?php

declare(strict_types=1);

use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Infrastructure\Notifications\PurchaseOrderCancelled;
use App\Modules\Inventory\Infrastructure\Notifications\PurchaseOrderSent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/*
 * KAN-501 / KAN-531: purchase orders. A piece costs 80 rupees and 5% GST here, so 84 rupees; the MRP is 100 rupees.
 */

require_once __DIR__.'/../../Support/purchasing.php';

uses(RefreshDatabase::class);

it('goes draft, sent, partly received, closed', function (): void {
    $staff = stockStaff('admin', name: 'Asha Rao');
    [$store, $size] = [priceStore(), packToBuy()];
    $order = draftOrder($staff, $store, supplier($staff), [[$size, 10]]);
    $url = ORDERS_TO_SUPPLIERS."/{$order['id']}";
    expect($order['status'])->toBe('draft');
    $staff->postJson(RECEIPTS, ['purchase_order_id' => $order['id']])->assertConflict()->assertJsonPath('code', 'PURCHASE_ORDER_WRONG_STATUS');
    $staff->postJson("{$url}/cancel", ['reason' => 'Not needed'])->assertConflict();
    $staff->postJson("{$url}/close", ['reason' => 'Not needed'])->assertConflict();

    $order = sendOrder($staff, $order)->assertOk()->assertJsonPath('data.order.status', 'sent')->json('data.order');
    sendOrder($staff, $order)->assertConflict()->assertJsonPath('code', 'PURCHASE_ORDER_NOT_DRAFT');
    $staff->deleteJson($url, ['version' => $order['version']])->assertConflict()->assertJsonPath('code', 'PURCHASE_ORDER_NOT_DRAFT');
    $staff->postJson("{$url}/close", ['reason' => 'Not needed'])->assertConflict()->assertJsonPath('code', 'PURCHASE_ORDER_WRONG_STATUS');

    foreach ([[4, true, 'partly_received', 4], [3, true, 'partly_received', 7], [3, null, 'closed', 10]] as $i => [$pieces, $later, $status, $received]) {
        $receipt = startReceipt($staff, $order);
        countGoods($staff, $receipt, $size, [batchOf($pieces)])->assertOk();
        typeInvoice($staff, $receipt, "INV-{$i}")->assertOk();
        finishReceipt($staff, $receipt, $later)->assertOk();
        $staff->getJson($url)->assertOk()->assertJsonPath('data.order.status', $status)->assertJsonPath('data.order.received_pieces', $received)->assertJsonCount($i + 1, 'data.receipts');
        if ($status === 'partly_received') {
            $staff->postJson("{$url}/cancel", ['reason' => 'Not needed'])->assertConflict()->assertJsonPath('code', 'PURCHASE_ORDER_WRONG_STATUS');
        }
    }
    $staff->postJson(RECEIPTS, ['purchase_order_id' => $order['id']])->assertConflict();
    expect(array_column($staff->getJson($url)->json('data.history'), 'type'))->toBe(['created', 'sent', 'received', 'received', 'received', 'closed']);
});

it('knows every step from one status to the next', function (): void {
    $steps = array_map(fn (PurchaseOrderStatus $from): array => array_map(fn (PurchaseOrderStatus $to): string => $to->value, $from->next()), array_column(PurchaseOrderStatus::cases(), null, 'value'));
    expect($steps)->toBe([
        'draft' => ['sent'], 'sent' => ['partly_received', 'closed', 'cancelled'], 'partly_received' => ['partly_received', 'closed'], 'closed' => [], 'cancelled' => [],
    ]);
});

it('works out the money and the day of the delivery', function (): void {
    $staff = stockStaff('admin');
    [$store, $milk, $soap] = [priceStore(), packToBuy(), packWithoutDate()];
    $staff->postJson(ORDERS_TO_SUPPLIERS, orderBody($store, supplier($staff, ['min_order_paise' => 500000]), [[$milk, 3, 3333], [$soap, 2, 5001]], ['note' => 'Back door']))->assertCreated()
        ->assertJsonPath('data.order.goods_paise', 20001)->assertJsonPath('data.order.gst_paise', 500 + 1800)->assertJsonPath('data.order.total_paise', 22301)
        ->assertJsonPath('data.order.expected_on', IndianDay::in(2))->assertJsonPath('data.order.note', 'Back door')->assertJsonPath('data.below_minimum', true)->assertJsonPath('data.can_send', true)
        ->assertJsonPath('data.lines.0.gst_rate', 5)->assertJsonPath('data.lines.1.gst_paise', 1800);
    // Not registered for GST, so none on the order.
    $staff->postJson(ORDERS_TO_SUPPLIERS, orderBody($store, supplier($staff, ['gstin' => null]), [[$milk, 3, 3333]]))->assertCreated()->assertJsonPath('data.order.gst_paise', 0);
});

it('checks the lines', function (): void {
    $staff = stockStaff('admin');
    [$store, $supplier, $milk] = [priceStore(), supplier($staff), packToBuy()];
    $errors = fn (array $lines, array $fields = []): array => catalogErrors($staff->postJson(ORDERS_TO_SUPPLIERS, orderBody($store, $supplier, $lines, $fields)));
    // 9,600 with 5% GST is above 10,000.
    expect($errors([[$milk, 1, 9600]]))->toHaveKey('lines.0.price_paise')
        ->and($errors([[$milk, 0]]))->toHaveKey('lines.0.pieces')
        ->and($errors([[$milk, 1], [$milk, 2]]))->toHaveKey('lines.0.pack_size_id')
        ->and($errors([], ['expected_on' => IndianDay::in(-1)]))->toHaveKey('expected_on')
        ->and($errors([], ['expected_on' => IndianDay::in(61)]))->toHaveKey('expected_on')
        ->and($errors([[medicine(), 1]]))->toHaveKey('lines.0.pack_size_id')
        ->and(catalogErrors($staff->postJson(ORDERS_TO_SUPPLIERS, orderBody(priceStore(otherCity()), $supplier, []))))->toHaveKey('supplier_id');
    expect(PurchaseOrder::query()->count())->toBe(0);
});

it('changes and deletes a draft, but not one that somebody else changed', function (): void {
    $staff = stockStaff('admin');
    [$store, $size] = [priceStore(), packToBuy()];
    $supplier = supplier($staff);
    $order = draftOrder($staff, $store, $supplier, [[$size, 10]]);
    $url = ORDERS_TO_SUPPLIERS."/{$order['number']}";
    $body = fn (int $version): array => ['version' => $version] + orderBody($store, $supplier, [[$size, 12]]);
    $staff->putJson($url, $body(1))->assertOk()->assertJsonPath('data.order.pieces', 12)->assertJsonPath('data.order.version', 2);
    $staff->putJson($url, $body(1))->assertConflict()->assertJsonPath('code', 'PURCHASE_ORDER_VERSION_CONFLICT');
    $staff->deleteJson($url, ['version' => 2])->assertNoContent();
    $staff->getJson($url)->assertNotFound();
});

it('lets somebody else approve a large order', function (): void {
    [$store, $size] = [priceStore(), packToBuy()];
    $supplier = supplier(stockStaff('admin'));
    [$manager, $head] = [stockStaff('store_manager', $store, 'Asha Rao'), stockStaff('city_head', priceCity(), 'Ravi Kumar')];
    // 298 pieces at 84 rupees are 25,032 rupees.
    $order = draftOrder($manager, $store, $supplier, [[$size, 298]]);
    $url = ORDERS_TO_SUPPLIERS."/{$order['id']}";
    $manager->getJson($url)->assertJsonPath('data.can_send', false);
    sendOrder($manager, $order)->assertForbidden()->assertJsonPath('code', 'PURCHASE_ORDER_NEEDS_APPROVAL');

    $order = $manager->postJson("{$url}/ask-for-approval", ['version' => $order['version']])->assertOk()->assertJsonPath('data.order.to_approve', true)->json('data.order');
    $head->getJson(ORDERS_TO_SUPPLIERS.'?tab=to_approve')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.counts.to_approve', 1);
    $manager->postJson("{$url}/send-back", ['reason' => 'Too much milk'])->assertForbidden();
    $order = $head->postJson("{$url}/send-back", ['reason' => 'Too much milk'])->assertOk()->assertJsonPath('data.order.to_approve', false)->assertJsonPath('data.order.sent_back_reason', 'Too much milk')->json('data.order');
    $head->postJson("{$url}/send-back", ['reason' => 'Too much milk'])->assertConflict()->assertJsonPath('code', 'PURCHASE_ORDER_NOT_WAITING');

    $order = $manager->postJson("{$url}/ask-for-approval", ['version' => $order['version']])->assertOk()->json('data.order');
    sendOrder($head, $order)->assertOk()->assertJsonPath('data.order.approved_by_name', 'Ravi Kumar')->assertJsonPath('data.order.sent_back_reason', null);

    $small = draftOrder($manager, $store, $supplier, [[$size, 297]]);
    $manager->postJson(ORDERS_TO_SUPPLIERS."/{$small['id']}/ask-for-approval", ['version' => 1])->assertConflict()->assertJsonPath('code', 'PURCHASE_ORDER_NEEDS_NO_APPROVAL');
    sendOrder($manager, $small)->assertOk()->assertJsonPath('data.order.approved_by_name', null);
});

it('emails the order with its PDF, and says when it is cancelled', function (): void {
    Notification::fake();
    $staff = stockStaff('admin');
    [$store, $size] = [priceStore(), packToBuy()];
    $order = draftOrder($staff, $store, supplier($staff), [[$size, 10]]);
    $order = sendOrder($staff, $order, 'email')->assertOk()->assertJsonPath('data.order.sent_to_email', 'orders@supplier.example')->json('data.order');
    Notification::assertSentOnDemand(PurchaseOrderSent::class, function (PurchaseOrderSent $sent, array $channels, AnonymousNotifiable $to) use ($order): bool {
        $mail = $sent->toMail($to);
        expect($mail->subject)->toContain($order['number'])->and($mail->rawAttachments[0]['name'])->toEndWith('.pdf')->and($mail->rawAttachments[0]['data'])->toStartWith('%PDF-');

        return $to->routes['mail'] === 'orders@supplier.example';
    });
    $staff->postJson(ORDERS_TO_SUPPLIERS."/{$order['id']}/cancel", ['reason' => 'Store is closed'])->assertOk()->assertJsonPath('data.order.status', 'cancelled')->assertJsonPath('data.order.end_reason', 'Store is closed');
    Notification::assertSentOnDemand(PurchaseOrderCancelled::class);

    $silent = draftOrder($staff, $store, supplier($staff, ['gstin' => null, 'email' => null]), [[$size, 10]]);
    sendOrder($staff, $silent, 'email')->assertConflict()->assertJsonPath('code', 'PURCHASE_ORDER_NOT_READY')->assertJsonPath('problems.0.field', 'email');
});

it('stays a draft when the email can not be sent', function (): void {
    $staff = stockStaff('admin');
    $order = draftOrder($staff, priceStore(), supplier($staff), [[packToBuy(), 10]]);
    // Nobody listens there.
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
    sendOrder($staff, $order, 'email')->assertStatus(502)->assertJsonPath('code', 'PURCHASE_ORDER_EMAIL_FAILED');
    expect(PurchaseOrder::query()->sole()->status)->toBe(PurchaseOrderStatus::Draft);
});

it('looks at an old draft again before it goes out', function (): void {
    $staff = stockStaff('admin');
    [$store, $size] = [priceStore(), packToBuy()];
    $empty = draftOrder($staff, $store, $supplier = supplier($staff), []);
    sendOrder($staff, $empty)->assertConflict()->assertJsonPath('code', 'PURCHASE_ORDER_NOT_READY')->assertJsonPath('problems.0.field', 'lines');
    $order = draftOrder($staff, $store, $supplier, [[$size, 10]]);
    $size->update(['mrp_paise' => 8300]);
    sendOrder($staff, $order)->assertConflict()->assertJsonPath('problems.0.field', 'lines.0.price_paise');
    $size->update(['mrp_paise' => 10000]);
    $this->travel(5)->days();
    sendOrder(stockStaff('admin'), $order)->assertConflict()->assertJsonPath('problems.0.field', 'expected_on');
});

it('gives the PDF', function (): void {
    $staff = stockStaff('admin');
    $lines = array_map(fn (int $i): array => [packToBuy(10000, 180, "Milk with a rather long name number {$i} from the farm"), $i], range(1, 40));
    $order = draftOrder($staff, priceStore(), supplier($staff), $lines, ['note' => 'Bring it to the back door (green gate) \\ ring twice']);
    $pdf = $staff->get(ORDERS_TO_SUPPLIERS."/{$order['id']}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
    expect($pdf)->toStartWith('%PDF-')->toContain('%%EOF')->and(preg_match_all('~/Type /Page\b~', $pdf))->toBeGreaterThan(1);
    if (getenv('KEEP_PDF') !== false) {
        file_put_contents((string) getenv('KEEP_PDF'), $pdf);
    }
});

it('copies an order once for each key', function (): void {
    $staff = stockStaff('admin');
    [$store, $size] = [priceStore(), packToBuy()];
    $order = sentOrder($staff, $store, supplier($staff), [[$size, 10]]);
    $url = ORDERS_TO_SUPPLIERS."/{$order['id']}/copy";
    $key = (string) Str::uuid();
    $copy = $staff->postJson($url, ['idempotency_key' => $key])->assertCreated()->assertJsonPath('data.order.status', 'draft')->assertJsonPath('data.order.pieces', 10)->json('data.order.id');
    expect($staff->postJson($url, ['idempotency_key' => $key])->assertSuccessful()->json('data.order.id'))->toBe($copy)->and(PurchaseOrder::query()->count())->toBe(2);
});

it('finds products with stock, what is on the way and the last price', function (): void {
    $staff = stockStaff('admin');
    [$store, $size, $supplier] = [priceStore(), packToBuy(), supplier($staff)];
    stockWith($store, $size, 5, 20);
    sentOrder($staff, $store, $supplier, [[$size, 12, 7000]]);
    $staff->getJson(ORDERS_TO_SUPPLIERS."/products?store_id={$store->id}&supplier_id={$supplier}&search=toned")->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.available', 5)->assertJsonPath('data.0.on_order', 12)->assertJsonPath('data.0.reorder_level', 20)->assertJsonPath('data.0.suggested_pieces', 23)
        ->assertJsonPath('data.0.price_paise', 7000)->assertJsonPath('data.0.last_bought.supplier_name', 'Fresh Dairy Traders')->assertJsonPath('data.0.supplier_sells_it', true);
    $staff->getJson(LOW_STOCK."?store_id={$store->id}")->assertOk()->assertJsonPath('data.0.on_order', 12);

    $next = draftOrder($staff, $store, $supplier, [[$size, 5, 8000]]);
    $staff->getJson(ORDERS_TO_SUPPLIERS."/{$next['id']}")->assertJsonPath('data.lines.0.last_price.price_paise', 7000)->assertJsonPath('data.lines.0.price_is_unusual', true);
});

it('lists by tab, and only the stores of the staff member', function (): void {
    $staff = stockStaff('admin');
    [$store, $size, $supplier] = [priceStore(), packToBuy(), supplier($staff)];
    $draft = draftOrder($staff, $store, $supplier, [[$size, 1]]);
    $sent = sentOrder($staff, $store, $supplier, [[$size, 2]], ['expected_on' => IndianDay::today()]);
    $gone = sentOrder($staff, $store, $supplier, [[$size, 3]]);
    $staff->postJson(ORDERS_TO_SUPPLIERS."/{$gone['id']}/cancel", ['reason' => 'Not needed'])->assertOk();
    $tab = fn (string $query): array => array_column($staff->getJson(ORDERS_TO_SUPPLIERS.$query)->assertOk()->json('data'), 'id');
    expect($tab(''))->toEqualCanonicalizing([$draft['id'], $sent['id']])->and($tab('?tab=closed'))->toBe([$gone['id']])->and($tab('?tab=all'))->toHaveCount(3)
        ->and($tab('?tab=late'))->toBe([])->and($tab('?search='.$sent['number']))->toBe([$sent['id']])->and($tab('?search=toned'))->toHaveCount(2);

    $other = stockStaff('store_manager', priceStore());
    $other->getJson(ORDERS_TO_SUPPLIERS)->assertOk()->assertJsonCount(0, 'data');
    $other->getJson(ORDERS_TO_SUPPLIERS."/{$draft['id']}")->assertNotFound();
    $other->getJson(ORDERS_TO_SUPPLIERS."/{$draft['id']}/pdf")->assertNotFound();
    $other->postJson(ORDERS_TO_SUPPLIERS, orderBody($store, $supplier, []))->assertNotFound();
    stockStaff(['inventory.purchase-orders.view'])->postJson(ORDERS_TO_SUPPLIERS, orderBody($store, $supplier, []))->assertForbidden();

    $this->travel(1)->days();
    stockStaff('admin')->getJson(ORDERS_TO_SUPPLIERS.'?tab=late')->assertJsonCount(1, 'data')->assertJsonPath('data.0.late', true);
});
