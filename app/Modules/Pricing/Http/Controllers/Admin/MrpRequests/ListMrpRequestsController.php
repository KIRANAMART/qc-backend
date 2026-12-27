<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\MrpRequests;

use App\Modules\Pricing\Application\MrpRequests\DescribeMrpRequests;
use App\Modules\Pricing\Application\MrpRequests\ListMrpRequests;
use App\Modules\Pricing\Application\MrpRequests\MrpRequestView;
use App\Modules\Pricing\Domain\Models\MrpRequest;
use App\Modules\Pricing\Http\Requests\Admin\MrpRequests\ListMrpRequestsRequest;
use App\Modules\Pricing\Http\Resources\MrpRequestResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags MRP requests
 */
final class ListMrpRequestsController
{
    /**
     * List the requests for a new MRP.
     *
     * Waiting ones oldest first, 20 per page (max 100). Needs permission catalog.products.edit and the "All cities" scope, because
     * the MRP is the same everywhere.
     */
    public function __invoke(ListMrpRequestsRequest $request, ListMrpRequests $list, DescribeMrpRequests $describe): AnonymousResourceCollection
    {
        $page = $list($request->status(), null, (int) ($request->validated('per_page') ?? 20));

        $views = array_column(array_map(fn (MrpRequestView $view): array => [$view->request->id, $view], $describe->many($page->items())), 1, 0);

        return MrpRequestResource::collection($page->through(fn (MrpRequest $asked): MrpRequestView => $views[$asked->id]));
    }
}
