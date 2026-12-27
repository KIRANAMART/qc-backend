<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\Imports;

use App\Modules\Catalog\Application\FileJobs\OpenJobFile;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Http\Resources\FileLinkResource;

/**
 * @tags Import and export
 */
final class OpenErrorFileController
{
    /**
     * Get the error file of an import.
     *
     * A link to a CSV with every line that was left out, as you sent it, with its line number and what to correct. Correct it
     * there and import that file. 404 FILE_NOT_AVAILABLE when nothing was left out. Needs permission catalog.import.view.
     */
    public function __invoke(FileJob $import, OpenJobFile $open): FileLinkResource
    {
        return new FileLinkResource($open->problems($import));
    }
}
