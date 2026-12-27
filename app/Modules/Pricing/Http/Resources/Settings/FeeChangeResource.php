<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Settings;

use App\Modules\Pricing\Application\Settings\SettingHistoryLine;
use App\Modules\Pricing\Domain\Enums\SettingSubject;
use App\Modules\Pricing\Domain\Settings\DeliveryFees;
use App\Modules\Pricing\Domain\Settings\ExtraCharges;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One line of the fee history. It can't be changed or deleted. Only the pair of its kind is filled.
 *
 * @property SettingHistoryLine $resource
 */
final class FeeChangeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $change = $this->resource->change;
        $delivery = $change->subject === SettingSubject::Delivery;

        return [
            'id' => $change->id,
            'changed_at' => $change->changed_at->toIso8601String(),
            // Null: the system.
            'changed_by_name' => $change->actor_name,
            // added: the first own fees | changed | removed: back to the city or the default
            'action' => $change->action,
            /** @var 'all'|'city'|'store' */
            'scope_type' => $change->scope_type,
            'scope_id' => $change->scope_id,
            // Null: all cities.
            'place_name' => $this->resource->place?->name,
            'place_code' => $this->resource->place?->code,
            'note' => $change->note,
            /** @var DeliveryFeesResource|null What counted there until then, own or not. Null: the first default. */
            'delivery_before' => $delivery ? $this->delivery($change->before) : null,
            /** @var DeliveryFeesResource|null */
            'delivery_after' => $delivery ? $this->delivery($change->after) : null,
            /** @var ExtraChargesResource|null */
            'charges_before' => $delivery ? null : $this->charges($change->before),
            /** @var ExtraChargesResource|null */
            'charges_after' => $delivery ? null : $this->charges($change->after),
        ];
    }

    /** @param  array<string, mixed>|null  $values */
    private function delivery(?array $values): ?DeliveryFeesResource
    {
        /** @var array{slabs: non-empty-list<array{from_paise: int, fee_paise: int}>, free_from_paise: int|null}|null $values */
        return $values === null ? null : new DeliveryFeesResource(DeliveryFees::fromArray($values));
    }

    /** @param  array<string, mixed>|null  $values */
    private function charges(?array $values): ?ExtraChargesResource
    {
        /** @var array{small_cart_on: bool, small_cart_below_paise: int, small_cart_fee_paise: int, handling_on: bool, handling_fee_paise: int}|null $values */
        return $values === null ? null : new ExtraChargesResource(ExtraCharges::fromArray($values));
    }
}
