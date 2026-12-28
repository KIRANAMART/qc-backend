<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Receipts;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class FinishReceiptRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Only needed after 409 RECEIPT_REST_OPEN. True: the order waits for the rest. False: the order is closed.
            'rest_comes_later' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    public function restComesLater(): ?bool
    {
        return $this->validated('rest_comes_later') === null ? null : $this->boolean('rest_comes_later');
    }
}
