<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Settings;

use App\Modules\Pricing\Application\Settings\SettingHistoryLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One line of the commission history. It can't be changed or deleted.
 *
 * @property SettingHistoryLine $resource
 */
final class CommissionChangeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $change = $this->resource->change;

        return [
            'id' => $change->id,
            'changed_at' => $change->changed_at->toIso8601String(),
            // Null: the system.
            'changed_by_name' => $change->actor_name,
            // added: the first own rate | changed | removed: back to the default
            'action' => $change->action,
            // Null: the default.
            'vendor_id' => $change->scope_id,
            'vendor_number' => $this->resource->vendor?->number,
            'vendor_name' => $this->resource->vendor?->name,
            'note' => $change->note,
            /** @var float|null What the vendor paid until then. Null: the first default. */
            'old_percent' => $change->before === null ? null : (int) $change->before['rate_bps'] / 100,
            /** @var float */
            'new_percent' => (int) $change->after['rate_bps'] / 100,
        ];
    }
}
