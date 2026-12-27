<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Exports;

use App\Modules\Catalog\Application\Exports\CreateExport;
use App\Modules\Catalog\Http\Requests\Admin\Exports\ExportRequest;
use App\Modules\Catalog\Http\Resources\FileJobResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Import and export
 */
final class CreateExportController
{
    /**
     * Start an export.
     *
     * Makes a CSV file in the background that an import can read again. 409 EXPORT_TOO_LARGE above 50,000 lines. Needs
     * permission catalog.import.view.
     *
     * @status 201
     */
    public function __invoke(ExportRequest $request, CreateExport $create): JsonResponse
    {
        return (new FileJobResource($create($request->filters())))->response()->setStatusCode(201);
    }
}
