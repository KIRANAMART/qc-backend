<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin;

use App\Modules\Pricing\Application\History\DescribeHistory;
use App\Modules\Pricing\Application\History\HistoryLine;
use App\Modules\Pricing\Application\History\ListPriceHistory;
use App\Modules\Pricing\Application\History\LowestPrice;
use App\Modules\Pricing\Domain\Models\PriceChange;
use App\Modules\Pricing\Http\Requests\Admin\ListHistoryRequest;
use App\Modules\Pricing\Http\Resources\PriceChangeResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Price history
 */
final class ListHistoryController
{
    /**
     * List price changes.
     *
     * Newest first, 50 at a time; go on with meta.next_cursor. For one product in one store, or one listing,
     * meta.lowest_30_days_paise has the lowest price of the last 30 days. Only your cities and stores. Needs permission
     * pricing.history.view.
     */
    public function __invoke(ListHistoryRequest $request, ListPriceHistory $list, DescribeHistory $describe, LowestPrice $lowest): AnonymousResourceCollection
    {
        $filters = $request->filters();
        $page = $list($filters);
        $lines = $describe(array_values($page->items()));
        $byId = array_column(array_map(fn (HistoryLine $line): array => [$line->change->id, $line], $lines), 1, 0);

        return PriceChangeResource::collection($page->through(fn (PriceChange $change): HistoryLine => $byId[$change->id]))->additional(['meta' => [
            /** @var int|null */
            'lowest_30_days_paise' => match (true) {
                ! $request->isOneItem($filters) || ($filters->of === 'vendors' && $lines === []) => null,
                $filters->of === 'stores' => $lowest->ofStore((string) $filters->storeId, (string) $filters->packSizeId),
                default => $lowest->ofListing((string) $filters->listingId),
            },
        ]]);
    }
}
