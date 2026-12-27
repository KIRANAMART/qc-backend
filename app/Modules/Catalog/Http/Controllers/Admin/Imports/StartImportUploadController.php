<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Imports;

use App\Modules\Catalog\Application\Imports\StartImportUpload;
use App\Modules\Catalog\Http\Requests\Admin\Imports\StartImportUploadRequest;
use App\Modules\Catalog\Http\Resources\ImportUploadResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Import and export
 */
final class StartImportUploadController
{
    /**
     * Start an import.
     *
     * Gives a link to send the CSV file to; then call check. Up to 5,000 lines and 10 MB. Needs the permissions
     * catalog.import.create, catalog.products.create and catalog.products.edit, and the "All cities" scope.
     *
     * @status 201
     */
    public function __invoke(StartImportUploadRequest $request, StartImportUpload $start): JsonResponse
    {
        return (new ImportUploadResource($start((string) $request->validated('file_name'), $request->mode())))->response()->setStatusCode(201);
    }
}
