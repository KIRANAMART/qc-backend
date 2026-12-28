<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class SendPurchaseOrderRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // As the screen loaded it.
            'version' => ['required', 'integer', 'min:1'],
            // email = we send it with the PDF | myself = "I have sent it", for example in WhatsApp
            'by' => ['required', 'in:email,myself'],
        ];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }

    public function byEmail(): bool
    {
        return $this->validated('by') === 'email';
    }
}
