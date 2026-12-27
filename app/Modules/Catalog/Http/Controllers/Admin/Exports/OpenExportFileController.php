<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Exports;

use App\Modules\Catalog\Application\FileJobs\OpenJobFile;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Http\Resources\FileLinkResource;

/**
 * @tags Import and export
 */
final class OpenExportFileController
{
    /**
     * Get the file of an export.
     *
     * A link to download it. 404 FILE_NOT_AVAILABLE before it is done and after 30 days. Needs permission catalog.import.view.
     */
    public function __invoke(FileJob $export, OpenJobFile $open): FileLinkResource
    {
        return new FileLinkResource($open->file($export));
    }
}
