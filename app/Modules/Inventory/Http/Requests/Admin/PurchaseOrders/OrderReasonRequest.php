<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

/** For cancelling, closing and sending back. */
final class OrderReasonRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // For the people who made the order, 5 letters or more.
            'reason' => ['required', 'string', 'min:5', 'max:200'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['reason.*' => 'Say why, 5 to 200 letters.'];
    }

    public function reason(): string
    {
        return (string) $this->text('reason');
    }
}
