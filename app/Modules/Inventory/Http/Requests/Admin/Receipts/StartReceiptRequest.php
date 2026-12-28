<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Receipts;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class StartReceiptRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['purchase_order_id' => ['required', 'ulid']];
    }

    public function orderId(): string
    {
        return (string) $this->id('purchase_order_id');
    }
}
