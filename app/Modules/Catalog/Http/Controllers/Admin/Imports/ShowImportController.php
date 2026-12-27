<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Imports;

use App\Modules\Catalog\Application\Imports\DescribeImport;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Http\Resources\ImportResource;

/**
 * @tags Import and export
 */
final class ShowImportController
{
    /**
     * Show an import.
     *
     * By id or number (IM-000031): its result, or how far it is. Needs permission catalog.import.view.
     */
    public function __invoke(FileJob $import, DescribeImport $describe): ImportResource
    {
        return new ImportResource($describe($import));
    }
}
