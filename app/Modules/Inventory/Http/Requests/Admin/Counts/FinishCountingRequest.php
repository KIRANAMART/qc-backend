<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Counts;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class FinishCountingRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // true = finish although some products are not counted. Their stock stays as it is.
            'leave_uncounted' => ['sometimes', 'boolean'],
        ];
    }
}
