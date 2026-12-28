<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Ledger;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\CursorPaginator;

/** GET /admin/v1/inventory/movements: everything that happened to our own goods in one store, newest first. */
final class ListMovements
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly FindsPackSizes $packSizes,
        private readonly DescribeMovements $describe,
    ) {}

    /** @return CursorPaginator<int, MovementView> */
    public function __invoke(MovementFilters $filters): CursorPaginator
    {
        $page = StockMovement::query()->where('store_id', $this->stores->one($filters->storeId)->id)->whereNull('vendor_id')
            ->where('created_at', '>=', $filters->days->from)->where('created_at', '<', $filters->days->until)
            ->when($filters->packSizeId !== null, fn (Builder $query) => $query->where('pack_size_id', $filters->packSizeId))
            ->when($filters->types !== [], fn (Builder $query) => $query->whereIn('type', $filters->types))
            ->when($filters->actorId !== null, fn (Builder $query) => $query->where('actor_id', $filters->actorId))
            ->when($filters->words !== null, fn (Builder $query) => $query->where(fn (Builder $either) => $either
                ->where('ref_number', strtoupper((string) $filters->words))
                ->orWhereIn('pack_size_id', $this->packSizes->search(new PackSizeSearch(words: $filters->words, activeOnly: false)))))
            ->orderByDesc('seq')->cursorPaginate($filters->perPage)->withQueryString();
        $views = ($this->describe)(array_values($page->items()));

        return $page->through(fn (StockMovement $movement): MovementView => $views[$movement->id]);
    }
}
