<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Settings;

use App\Modules\Pricing\Application\Settings\SettingHistoryLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One line of the history of cash on delivery. It can't be changed or deleted.
 *
 * @property SettingHistoryLine $resource
 */
final class CodChangeResource extends JsonResource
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
            // added: the first own setting | changed | removed: back to the default
            'action' => $change->action,
            // Null: the default.
            'city_id' => $change->scope_id,
            'city_name' => $this->resource->place?->name,
            'note' => $change->note,
            /** @var array{enabled: bool, max_order_paise: int}|null What counted there until then. Null: the first default. */
            'before' => $change->before,
            /** @var array{enabled: bool, max_order_paise: int} */
            'after' => $change->after,
        ];
    }
}
