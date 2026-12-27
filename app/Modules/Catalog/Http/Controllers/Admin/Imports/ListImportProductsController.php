<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Imports;

use App\Modules\Catalog\Application\Imports\ListImportProducts;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Http\Requests\Admin\Imports\ListImportProductsRequest;
use App\Modules\Catalog\Http\Resources\ImportProductResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Import and export
 */
final class ListImportProductsController
{
    /**
     * List the products of an import.
     *
     * What it does with each product, and what is wrong with the ones it leaves out. Kept for 30 days. Needs permission
     * catalog.import.view.
     */
    public function __invoke(ListImportProductsRequest $request, FileJob $import, ListImportProducts $list): AnonymousResourceCollection
    {
        $show = $request->validated('show');

        return ImportProductResource::collection($list($import, is_string($show) ? $show : null, (int) ($request->validated('per_page') ?? 20)));
    }
}
