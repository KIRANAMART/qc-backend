<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Counts;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class AddCountProductRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'pack_size_id' => ['required_without:barcode', 'nullable', 'ulid'],
            // As the scanner reads it, instead of pack_size_id.
            'barcode' => ['required_without:pack_size_id', 'nullable', 'string', 'max:50'],
        ];
    }

    public function packSizeId(): ?string
    {
        return $this->id('pack_size_id');
    }

    public function barcode(): ?string
    {
        return $this->text('barcode');
    }
}
