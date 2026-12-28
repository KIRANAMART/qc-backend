<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Customer;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class TurnOnAlertRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pack_size_id' => ['required', 'ulid'],
            // What the customer calls the address, "Home". Letters and numbers only, because it can come back in an SMS.
            'place_name' => ['nullable', 'string', 'max:40', 'regex:/\A[\pL\pM\pN \'-]+\z/u'],
        ];
    }

    public function packSizeId(): string
    {
        return (string) $this->id('pack_size_id');
    }

    public function placeName(): ?string
    {
        return $this->text('place_name');
    }
}
