<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderEventType;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrderLine;
use Illuminate\Support\Str;

/** Lines, sums and the history of an order, for the actions of this folder. */
final class WriteOrder
{
    public function __construct(private readonly CurrentStaffMember $staff) {}

    public function lines(PurchaseOrder $order, LinePlan $plan): void
    {
        $order->lines()->delete();
        PurchaseOrderLine::query()->insert(array_map(fn (array $row): array => ['id' => strtolower((string) Str::ulid()), 'order_id' => $order->id, ...$row], $plan->rows));
        $order->unsetRelation('lines');
        $order->fill(['goods_paise' => $plan->goodsPaise(), 'gst_paise' => $plan->gstPaise()]);
    }

    public function event(PurchaseOrder $order, PurchaseOrderEventType $type, ?string $note = null): void
    {
        $order->events()->create(['type' => $type, 'note' => $note, 'actor_name' => $this->staff->name()]);
    }
}
