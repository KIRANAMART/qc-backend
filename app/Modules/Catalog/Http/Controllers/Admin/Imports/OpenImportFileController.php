<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Imports;

use App\Modules\Catalog\Application\FileJobs\OpenJobFile;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Http\Resources\FileLinkResource;

/**
 * @tags Import and export
 */
final class OpenImportFileController
{
    /**
     * Get the file of an import.
     *
     * A link to the file as it was sent. 404 FILE_NOT_AVAILABLE after 30 days. Needs permission catalog.import.view.
     */
    public function __invoke(FileJob $import, OpenJobFile $open): FileLinkResource
    {
        return new FileLinkResource($open->file($import));
    }
}
