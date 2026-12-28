<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\StockFiles;

use App\Modules\Inventory\Application\StockFiles\OwnStockFiles;
use App\Modules\Inventory\Domain\Enums\StockFileStatus;
use App\Modules\Inventory\Http\Requests\Vendor\ListStockFilesRequest;
use App\Modules\Inventory\Http\Resources\Vendor\StockFileResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags My stock files
 */
final class ListStockFilesController
{
    /**
     * List my stock files.
     *
     * Of everybody in your shop in the last 90 days, newest first. Needs permission inventory.view.
     */
    public function __invoke(ListStockFilesRequest $request, OwnStockFiles $files): AnonymousResourceCollection
    {
        return StockFileResource::collection($files->query()->where('status', '<>', StockFileStatus::Uploading)->orderByDesc('number')->paginate($request->size())->withQueryString());
    }
}
