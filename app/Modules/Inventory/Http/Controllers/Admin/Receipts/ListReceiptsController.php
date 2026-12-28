<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Receipts;

use App\Modules\Inventory\Application\Receipts\ListReceipts;
use App\Modules\Inventory\Http\Requests\Admin\Receipts\ListReceiptsRequest;
use App\Modules\Inventory\Http\Resources\GoodsReceiptResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Goods receipts
 */
final class ListReceiptsController
{
    /**
     * List goods receipts.
     *
     * Newest first, 20 per page (max 100). Only your cities and stores. Needs permission inventory.inward.view.
     */
    public function __invoke(ListReceiptsRequest $request, ListReceipts $list): AnonymousResourceCollection
    {
        return GoodsReceiptResource::collection($list($request->filters())->withPath($request->url())->withQueryString());
    }
}
