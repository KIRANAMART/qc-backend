<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Vendor;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class StartStockUploadRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // One of your locations. The whole file is for it.
            'location_id' => ['required', 'ulid'],
            // A CSV file.
            'file_name' => ['bail', 'required', 'string', 'max:150', 'regex:/\.csv\z/i'],
            // Up to 10 MB (10485760 bytes).
            'size_bytes' => ['required', 'integer', 'min:1', 'max:'.(int) config('inventory.vendor_stock.files.max_bytes')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'location_id.*' => 'Pick the location this file is for.',
            'file_name.max' => 'Give the file a shorter name.',
            'file_name.*' => 'Pick a CSV file. In Excel use "Save as" and then "CSV UTF-8 (Comma delimited)".',
            'size_bytes.max' => 'The file is larger than 10 MB.',
            'size_bytes.*' => 'This file is empty.',
        ];
    }

    public function locationId(): string
    {
        return (string) $this->id('location_id');
    }
}
