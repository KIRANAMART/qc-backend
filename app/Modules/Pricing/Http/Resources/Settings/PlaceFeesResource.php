<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Settings;

use App\Modules\Pricing\Application\Fees\FeeSource;
use App\Modules\Pricing\Application\Fees\PlaceFees;
use App\Modules\Pricing\Domain\Enums\FeeKind;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Models\FeeConfig;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The fees that count at a place. Amounts are paise with GST.
 *
 * @property PlaceFees $resource
 */
final class PlaceFeesResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $place = $this->resource->place;
        [$delivery, $charges] = [$this->resource->of(FeeKind::Delivery), $this->resource->of(FeeKind::Charges)];

        return [
            'scope_type' => $place->type,
            'scope_id' => $place->id,
            // Null: all cities.
            'name' => $place->name,
            // BLR or BLR-01.
            'code' => $place->code,
            // The city itself, or the city of the store.
            'city_id' => $place->cityId,
            'may_edit' => $this->resource->mayEdit,
            // GST that is inside every fee.
            'gst_percent' => (int) config('pricing.settings.fees_gst_percent'),
            'delivery' => [
                ...$this->source($delivery),
                'fees' => $this->delivery($delivery->set),
                /** @var DeliveryFeesResource|null What counts after "remove own fees". Null: nothing to remove. */
                'without_own' => $delivery->otherwise === null ? null : $this->delivery($delivery->otherwise),
            ],
            'charges' => [
                ...$this->source($charges),
                'fees' => $this->charges($charges->set),
                /** @var ExtraChargesResource|null What counts after "remove own fees". Null: nothing to remove. */
                'without_own' => $charges->otherwise === null ? null : $this->charges($charges->otherwise),
            ],
        ];
    }

    /** @return array{own: bool, from_scope_type: RuleScope, version: int, changed_by_name: string|null, changed_at: string} */
    private function source(FeeSource $source): array
    {
        return [
            'own' => $source->own,
            // Where the fees come from: the place itself, its city, or all.
            'from_scope_type' => $source->set->scope_type,
            // For the next change of this place. 0: no own fees yet.
            'version' => $source->own ? $source->set->version : 0,
            // Null: the system.
            'changed_by_name' => $source->set->updated_by_name,
            'changed_at' => $source->set->updated_at->toIso8601String(),
        ];
    }

    private function delivery(FeeConfig $set): DeliveryFeesResource
    {
        return new DeliveryFeesResource($set->fees());
    }

    private function charges(FeeConfig $set): ExtraChargesResource
    {
        return new ExtraChargesResource($set->fees());
    }
}
