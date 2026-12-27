<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\Imports\ImportView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An import with its result, or how far it is.
 *
 * @property ImportView $resource
 */
final class ImportResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $job = $this->resource->job;
        $counts = $this->resource->counts;

        return [
            'id' => $job->id,
            /** @var string IM-000031. Works in the address too. */
            'number' => $job->displayNumber(),
            'status' => $job->status,
            /** @var bool Another file is before it. */
            'waiting_in_queue' => $job->status->isWorking() && $job->worked_at === null,
            'file_name' => $job->file_name,
            /** @var 'add_new'|'add_and_change' */
            'mode' => $job->mayChange() ? 'add_and_change' : 'add_new',
            /** @var int Lines without the column names, empty lines and examples. */
            'rows' => $job->rows,
            /** @var list<string> Columns we don't know. They are skipped. */
            'ignored_columns' => $job->ignored_columns,
            /** @var array{products: int, checked: int, new: int, changed: int, unchanged: int, drafts: int, left_out: int, left_out_rows: int, saved: int, lower_mrps: int} Products in the file, except left_out_rows (lines) and lower_mrps (pack sizes). Progress of the check: checked of products; of the import: saved. drafts: active in the file, but something is missing. */
            'counts' => [
                'products' => $counts['products'],
                'checked' => $counts['checked'],
                'new' => $counts['new'],
                'changed' => $counts['changed'],
                'unchanged' => $counts['unchanged'],
                'drafts' => $counts['drafts'],
                'left_out' => $counts['left_out'],
                'left_out_rows' => $counts['left_out_rows'],
                'saved' => $counts['saved'],
                'lower_mrps' => $counts['lower_mrps'],
            ],
            /** @var string|null Why it failed. */
            'problem' => $job->problem,
            /** @var int|null Stopped or failed: the line where it goes on. */
            'goes_on_at_line' => $this->resource->firstWaitingLine,
            'has_file' => $job->has_file,
            /** @var bool Is there a file with the lines that were left out? */
            'has_error_file' => $job->has_error_file,
            'created_by' => $job->created_by_name,
            'created_at' => $job->created_at->toIso8601String(),
            'checked_at' => $job->checked_at?->toIso8601String(),
            'started_at' => $job->started_at?->toIso8601String(),
            'finished_at' => $job->finished_at?->toIso8601String(),
        ];
    }
}
