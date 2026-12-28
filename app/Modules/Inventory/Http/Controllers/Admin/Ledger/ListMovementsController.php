<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Ledger;

use App\Modules\Inventory\Application\Ledger\ListMovements;
use App\Modules\Inventory\Http\Requests\Admin\ListMovementsRequest;
use App\Modules\Inventory\Http\Resources\StockMovementResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Stock ledger
 */
final class ListMovementsController
{
    /**
     * List stock movements.
     *
     * Everything that happened to our own goods of one store, newest first, 50 at a time; go on with meta.next_cursor. A store
     * outside your cities is 404. Needs permission inventory.ledger.view.
     */
    public function __invoke(ListMovementsRequest $request, ListMovements $list): AnonymousResourceCollection
    {
        return StockMovementResource::collection($list($request->filters()));
    }
}
