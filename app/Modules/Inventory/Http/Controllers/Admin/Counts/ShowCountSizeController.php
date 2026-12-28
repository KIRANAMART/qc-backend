<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Counts;

use App\Modules\Inventory\Application\Counts\ShowCountSize;
use App\Modules\Inventory\Http\Requests\Admin\Counts\CountChoiceRequest;
use App\Modules\Inventory\Http\Resources\StockCountSizeResource;

/**
 * @tags Stock counts
 */
final class ShowCountSizeController
{
    /**
     * Show how large a count would be.
     *
     * Nothing is saved. overlap has the open count that would be in the way. Needs permission inventory.audits.create.
     */
    public function __invoke(CountChoiceRequest $request, ShowCountSize $show): StockCountSizeResource
    {
        return new StockCountSizeResource($show($request->choice()));
    }
}
