<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Vendor;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class StartStockFileRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        // true = the rows to look at again are right.
        return ['confirm_look_again' => ['sometimes', 'boolean']];
    }
}
