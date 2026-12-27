<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Admin\FileJobs;

use App\Modules\Catalog\Application\FileJobs\ListFileJobs;
use App\Modules\Catalog\Domain\Enums\FileJobKind;
use App\Modules\Catalog\Http\Requests\Admin\FileJobs\ListFileJobsRequest;
use App\Modules\Catalog\Http\Resources\FileJobResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Import and export
 */
final class ListFileJobsController
{
    /**
     * List imports and exports.
     *
     * Of all staff, the last 90 days, newest first. Needs permission catalog.import.view.
     */
    public function __invoke(ListFileJobsRequest $request, ListFileJobs $list): AnonymousResourceCollection
    {
        return FileJobResource::collection($list(FileJobKind::tryFrom((string) $request->validated('kind')), (int) ($request->validated('per_page') ?? 20)));
    }
}
