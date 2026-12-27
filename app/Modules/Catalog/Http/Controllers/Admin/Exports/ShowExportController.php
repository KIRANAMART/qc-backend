<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Exports;

use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Http\Resources\FileJobResource;

/**
 * @tags Import and export
 */
final class ShowExportController
{
    /**
     * Show an export.
     *
     * By id or number (EX-000032). Needs permission catalog.import.view.
     */
    public function __invoke(FileJob $export): FileJobResource
    {
        return new FileJobResource($export);
    }
}
