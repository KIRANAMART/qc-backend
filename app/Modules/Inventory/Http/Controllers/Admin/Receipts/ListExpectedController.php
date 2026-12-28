<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Receipts;

use App\Modules\Inventory\Application\Receipts\ListExpectedDeliveries;
use App\Modules\Inventory\Http\Requests\Admin\Receipts\ListExpectedRequest;
use App\Modules\Inventory\Http\Resources\ExpectedDeliveryResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Goods receipts
 */
final class ListExpectedController
{
    /**
     * List expected deliveries.
     *
     * Purchase orders of which something still has to come, late ones first, 20 per page (max 100). Without prices. Only your
     * cities and stores. Needs permission inventory.inward.view.
     */
    public function __invoke(ListExpectedRequest $request, ListExpectedDeliveries $list): AnonymousResourceCollection
    {
        return ExpectedDeliveryResource::collection($list($request->storeId(), $request->words(), $request->rowsPerPage())->withPath($request->url())->withQueryString());
    }
}
