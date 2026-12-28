<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class CopyPurchaseOrderRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // The same key again is the same copy.
            'idempotency_key' => ['required', 'string', 'min:16', 'max:64'],
        ];
    }

    public function idempotencyKey(): string
    {
        return (string) $this->validated('idempotency_key');
    }
}
