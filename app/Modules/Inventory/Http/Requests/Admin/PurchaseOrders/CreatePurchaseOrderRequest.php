<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders;

final class CreatePurchaseOrderRequest extends PurchaseOrderRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // It can't be changed later.
            'store_id' => ['required', 'ulid'],
            ...parent::rules(),
            // Made up by the screen when the form opens. The same key again is the same order.
            'idempotency_key' => ['required', 'string', 'min:16', 'max:64'],
        ];
    }

    public function storeId(): string
    {
        return (string) $this->id('store_id');
    }

    public function idempotencyKey(): string
    {
        return (string) $this->validated('idempotency_key');
    }
}
