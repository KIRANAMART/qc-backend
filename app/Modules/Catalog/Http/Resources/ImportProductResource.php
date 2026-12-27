<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Domain\Models\ImportProblem;
use App\Modules\Catalog\Domain\Models\ImportProduct;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One product of an import file.
 *
 * @property ImportProduct $resource
 */
final class ImportProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $row = $this->resource;

        return [
            'id' => $row->id,
            'name' => $row->name,
            /** @var list<int> Lines in the file; the column names are line 1. */
            'lines' => array_column($row->rows, 'line'),
            'status' => $row->status,
            /** @var 'create'|'change'|null Null before the check. */
            'action' => $row->action?->value,
            /** @var string|null The product in the catalog: before the import for a change, after it for a new one. */
            'product_id' => $row->product_id,
            /** @var bool Active in the file, but it comes in as a draft because of "missing". */
            'draft' => $row->draft,
            'missing' => $row->missing,
            /** @var list<string> Columns that change something in a saved product. */
            'changed_columns' => $row->changed_columns,
            /** @var list<array{line: int, column: string, value: string, message: string}> Why it is left out. column "" = the whole line. */
            'problems' => $row->problems->map(fn (ImportProblem $problem): array => [
                'line' => $problem->line,
                'column' => $problem->column,
                'value' => $problem->value,
                'message' => $problem->message,
            ])->values()->all(),
        ];
    }
}
