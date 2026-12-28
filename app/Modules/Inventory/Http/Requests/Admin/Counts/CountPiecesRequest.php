<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Counts;

use App\Modules\Inventory\Http\Requests\InventoryRequest;
use Illuminate\Support\Carbon;

final class CountPiecesRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // All pieces of this product, also those that are packed for nobody yet. 0 = none there, null = not counted after all.
            'counted' => ['present', 'nullable', 'integer', 'min:0', 'max:'.config('inventory.counts.max_pieces')],
            // When it was counted, with the time zone, for a phone that had no network. Default: now. Older than the saved count = ignored.
            'counted_at' => ['sometimes', 'nullable', 'date'],
        ];
    }

    public function pieces(): ?int
    {
        $pieces = $this->validated('counted');

        return $pieces === null ? null : (int) $pieces;
    }

    public function countedAt(): ?Carbon
    {
        $at = $this->validated('counted_at');

        return $at === null ? null : Carbon::parse((string) $at);
    }
}
