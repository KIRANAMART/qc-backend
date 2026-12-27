<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Imports;

use App\Modules\Catalog\Application\Imports\CheckImport;
use App\Modules\Catalog\Application\Imports\DescribeImport;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use App\Modules\Catalog\Http\Resources\ImportResource;

/**
 * @tags Import and export
 */
final class CheckImportController
{
    /**
     * Check the file.
     *
     * After the upload, or again after you corrected something in the catalog. Nothing is saved yet. A file we can't use gives
     * 400 at once; the products are checked in the background, so ask for the import until its status is checked. 409
     * FILE_JOB_WRONG_STATUS when the import started already. Needs the permissions of an import.
     */
    public function __invoke(CatalogChangeRequest $request, FileJob $import, CheckImport $check, DescribeImport $describe): ImportResource
    {
        return new ImportResource($describe($check($import)));
    }
}
