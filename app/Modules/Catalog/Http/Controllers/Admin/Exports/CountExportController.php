<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Exports;

use App\Modules\Catalog\Application\Exports\ExportedProducts;
use App\Modules\Catalog\Http\Requests\Admin\Exports\ExportRequest;
use Illuminate\Http\JsonResponse;

/**
 * @tags Import and export
 */
final class CountExportController
{
    /**
     * Count what an export would have.
     *
     * One line per pack size. More than max_rows can't be exported in one file. Needs permission catalog.import.view.
     */
    public function __invoke(ExportRequest $request, ExportedProducts $products): JsonResponse
    {
        $count = $products->count($request->filters());

        return new JsonResponse(['data' => ['products' => $count['products'], 'rows' => $count['rows'], 'max_rows' => (int) config('catalog.files.max_export_rows')]]);
    }
}
