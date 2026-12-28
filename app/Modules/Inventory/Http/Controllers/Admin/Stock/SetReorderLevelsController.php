<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Stock;

use App\Modules\Inventory\Application\Stock\SetReorderLevels;
use App\Modules\Inventory\Http\Requests\Admin\Stock\SetReorderLevelsRequest;
use Illuminate\Http\JsonResponse;

/**
 * @tags Stock
 */
final class SetReorderLevelsController
{
    /**
     * Set the reorder levels of many products.
     *
     * Up to 100 of one store, all or nothing. 409 STOCK_LEVEL_VERSION_CONFLICT with stock_item_ids when somebody else changed
     * some of them meanwhile. Needs permission inventory.overview.edit.
     */
    public function __invoke(SetReorderLevelsRequest $request, SetReorderLevels $set): JsonResponse
    {
        /** @var int products with another level than before */
        $changed = $set($request->storeId(), $request->levels());

        return new JsonResponse(['data' => ['changed_products' => $changed]]);
    }
}
