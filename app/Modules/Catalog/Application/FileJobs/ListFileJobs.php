<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\FileJobs;

use App\Modules\Catalog\Domain\Enums\FileJobKind;
use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use App\Modules\Catalog\Domain\Models\FileJob;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** GET /admin/v1/catalog/file-jobs, newest first. Uploads that were never finished are left out. */
final class ListFileJobs
{
    /** @return LengthAwarePaginator<int, FileJob> */
    public function __invoke(?FileJobKind $kind, int $perPage): LengthAwarePaginator
    {
        return FileJob::query()
            ->where('status', '<>', FileJobStatus::Uploading)
            ->when($kind !== null, fn (Builder $query) => $query->where('kind', $kind))
            ->orderByDesc('number')
            ->paginate($perPage)
            ->withQueryString();
    }
}
