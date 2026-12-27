<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Imports;

use App\Modules\Catalog\Application\Imports\DescribeImport;
use App\Modules\Catalog\Application\Imports\StartImport;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use App\Modules\Catalog\Http\Resources\ImportResource;

/**
 * @tags Import and export
 */
final class StartImportController
{
    /**
     * Import the checked products.
     *
     * Or go on after it was stopped or failed. Runs in the background; lines with a problem are left out. 409
     * IMPORT_CHECK_TOO_OLD after 24 hours, IMPORT_NOTHING_TO_DO, FILE_JOB_WRONG_STATUS. Needs the permissions of an import.
     */
    public function __invoke(CatalogChangeRequest $request, FileJob $import, StartImport $start, DescribeImport $describe): ImportResource
    {
        return new ImportResource($describe($start($import)));
    }
}
