<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Domain\Enums\FileJobKind;
use App\Modules\Catalog\Domain\Models\FileJob;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An import or export in the list, and an export on its own.
 *
 * @property FileJob $resource
 */
final class FileJobResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $job = $this->resource;

        return [
            'id' => $job->id,
            /** @var string IM-000031 or EX-000032. Works in the address too. */
            'number' => $job->displayNumber(),
            'kind' => $job->kind,
            'status' => $job->status,
            /** @var bool Another file is before it. */
            'waiting_in_queue' => $job->status->isWorking() && $job->worked_at === null,
            'file_name' => $job->file_name,
            /** @var int Lines without the column names. */
            'rows' => $job->rows,
            /** @var array{mode: 'add_new'|'add_and_change'}|array{category_id: string|null, brand_id: string|null, status: string|null, columns: 'all'|'prices'} */
            'options' => $job->options,
            /** @var int|null Products in the file of a finished export, or saved by a finished import. */
            'products' => $job->counts[$job->kind === FileJobKind::Import ? 'saved' : 'products'] ?? null,
            /** @var string|null Why it failed. */
            'problem' => $job->problem,
            /** @var bool Can the file be downloaded? Files are deleted after 30 days. */
            'has_file' => $job->has_file,
            /** @var bool Is there a file with the lines that were left out? */
            'has_error_file' => $job->has_error_file,
            'created_by' => $job->created_by_name,
            'created_at' => $job->created_at->toIso8601String(),
            'started_at' => $job->started_at?->toIso8601String(),
            'finished_at' => $job->finished_at?->toIso8601String(),
        ];
    }
}
