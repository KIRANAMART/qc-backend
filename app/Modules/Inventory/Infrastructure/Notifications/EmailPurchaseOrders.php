<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Notifications;

use App\Modules\Inventory\Application\PurchaseOrders\DrawsPurchaseOrders;
use App\Modules\Inventory\Application\PurchaseOrders\EmailsPurchaseOrders;
use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

final class EmailPurchaseOrders implements EmailsPurchaseOrders
{
    public function __construct(
        private readonly DrawsPurchaseOrders $draw,
        private readonly FindsDarkStores $stores,
    ) {}

    public function send(PurchaseOrder $order, string $address): void
    {
        try {
            Notification::route('mail', $address)->notifyNow(new PurchaseOrderSent($order->displayNumber(), (string) config('inventory.company.legal_name'),
                $order->supplier->contact_name, $this->stores->all()[$order->store_id]->label(), $order->expected_on, (string) $order->sent_by_name, $this->draw->pdf($order)));
        } catch (TransportExceptionInterface $exception) {
            report($exception);
            throw PurchaseException::emailFailed($address);
        }
    }

    public function cancelled(PurchaseOrder $order, string $address): void
    {
        Notification::route('mail', $address)->notify(new PurchaseOrderCancelled($order->displayNumber(), (string) config('inventory.company.legal_name'), $order->supplier->contact_name));
    }
}
