<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Counts\CountView;
use App\Modules\Inventory\Domain\Enums\CountScope;
use App\Modules\Inventory\Domain\Enums\CountStatus;
use App\Modules\Inventory\Domain\Models\StockCount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property CountView $resource
 */
final class StockCountResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        [$count, $store, $totals] = [$this->resource->count, $this->resource->store, $this->resource->totals];

        return [
            'id' => $count->id,
            /** @var string SC-000015 */
            'number' => $count->displayNumber(),
            /** @var array{id: string, code: string, name: string} */
            'store' => ['id' => $store->id, 'code' => $store->code, 'name' => $store->name],
            /** @var CountScope store | categories | products */
            'scope' => $count->scope,
            // "Whole store" or "Dairy, Snacks"
            'title' => $count->title,
            /** @var CountStatus counting | to_review | finished | rejected | cancelled */
            'status' => $count->status,
            /** @var int */
            'products' => $totals->products,
            /** @var int */
            'counted' => $totals->counted,
            /** @var array{products: int, missing_pieces: int, extra_pieces: int, missing_paise: int, extra_paise: int, without_value: int}|null Null while it is counted: whoever counts must not see it. without_value: products left out of the amounts. */
            'differences' => $this->resource->showsDifferences() ? [
                'products' => $totals->differences, 'missing_pieces' => $totals->missingPieces, 'extra_pieces' => $totals->extraPieces,
                'missing_paise' => $totals->missingPaise, 'extra_paise' => $totals->extraPaise, 'without_value' => $totals->withoutValue,
            ] : null,
            /** @var bool Nobody counted anything for two days. */
            'is_quiet' => $this->resource->isQuiet(),
            /** @var bool You counted here, so only a super admin may also decide about it. */
            'counted_by_you' => $this->resource->countedByMe,
            /** @var array{id: string, number: string}|null This count checks some products of that one again. */
            'again_of' => self::link($this->resource->againOf),
            /** @var array{id: string, number: string}|null Some products of this count are counted again there. */
            'counted_again_in' => self::link($this->resource->countedAgainIn),
            'created_by_name' => $count->created_by_name,
            'created_at' => $count->created_at->toIso8601String(),
            /** @var string|null */
            'last_counted_at' => $count->last_counted_at?->toIso8601String(),
            /** @var string|null When the counting was finished. */
            'submitted_at' => $count->submitted_at?->toIso8601String(),
            // Who approved, rejected or cancelled it. Null when there was no difference to approve.
            'decided_by_name' => $count->decided_by_name,
            /** @var string|null */
            'decided_at' => $count->decided_at?->toIso8601String(),
            // Why it was rejected.
            'decision_note' => $count->decision_note,
        ];
    }

    /** @return array{id: string, number: string}|null */
    private static function link(?StockCount $count): ?array
    {
        return $count === null ? null : ['id' => $count->id, 'number' => $count->displayNumber()];
    }
}
