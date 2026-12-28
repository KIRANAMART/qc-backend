<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class OrderVersionRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // As the screen loaded it.
            'version' => ['required', 'integer', 'min:1'],
        ];
    }

    public function version(): int
    {
        return (int) $this->validated('version');
    }
}
