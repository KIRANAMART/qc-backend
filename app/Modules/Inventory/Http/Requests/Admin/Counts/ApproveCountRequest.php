<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Counts;

use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class ApproveCountRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Lines with a difference that should be counted again. Their stock stays as it is, and a new count starts for them.
            'recount_line_ids' => ['sometimes', 'list', 'max:5000'],
            'recount_line_ids.*' => ['ulid'],
        ];
    }

    /** @return list<string> */
    public function recountLineIds(): array
    {
        return $this->ids('recount_line_ids');
    }
}
