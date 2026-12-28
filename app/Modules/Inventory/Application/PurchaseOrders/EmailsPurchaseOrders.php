<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;

interface EmailsPurchaseOrders
{
    /**
     * The order as a PDF. Returns when the mail service took it.
     *
     * @throws PurchaseException when it did not
     */
    public function send(PurchaseOrder $order, string $address): void;

    /** After the transaction, tried again when the mail service is away. */
    public function cancelled(PurchaseOrder $order, string $address): void;
}
