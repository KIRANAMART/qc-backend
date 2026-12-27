<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Imports;

use App\Modules\Catalog\Application\Imports\DescribeImport;
use App\Modules\Catalog\Application\Imports\StopImport;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Http\Requests\Admin\CatalogChangeRequest;
use App\Modules\Catalog\Http\Resources\ImportResource;

/**
 * @tags Import and export
 */
final class StopImportController
{
    /**
     * Stop an import.
     *
     * Before the import started it is cancelled. While it runs it stops after the current product: what was saved stays, and
     * start goes on with the rest. 409 FILE_JOB_WRONG_STATUS when it ended already. Needs the permissions of an import.
     */
    public function __invoke(CatalogChangeRequest $request, FileJob $import, StopImport $stop, DescribeImport $describe): ImportResource
    {
        return new ImportResource($describe($stop($import)));
    }
}
