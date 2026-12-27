<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Application\FileJobs\MoveFileJob;
use App\Modules\Catalog\Application\FileJobs\WorkTime;
use App\Modules\Catalog\Application\Products\LoadProductContext;
use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use App\Modules\Catalog\Domain\Enums\ImportProductStatus;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Domain\Models\ImportProblem;
use App\Modules\Catalog\Domain\Models\ImportProduct;
use Illuminate\Support\Facades\DB;

/** Works out what each product of the file would do. Nothing in the catalog changes. Safe to run twice. */
final class RunImportCheck
{
    public function __construct(
        private readonly PlanImportProduct $plan,
        private readonly LoadProductContext $context,
        private readonly WriteErrorFile $errors,
        private readonly MoveFileJob $move,
    ) {}

    /** @return bool is it finished? */
    public function __invoke(FileJob $job): bool
    {
        $time = new WorkTime($job, FileJobStatus::Checking);
        $catalog = new ImportCatalog(($this->context)());

        foreach ($job->products()->where('status', ImportProductStatus::Waiting)->pluck('id') as $id) {
            if ($time->isOver()) {
                return false;
            }
            DB::transaction(fn () => $this->check((string) $id, $catalog));
        }

        $hasErrorFile = ($this->errors)($job);
        ($this->move)($job, [FileJobStatus::Checking], FileJobStatus::Checked, ['checked_at' => now(), 'has_error_file' => $hasErrorFile]);

        return true;
    }

    private function check(string $id, ImportCatalog $catalog): void
    {
        $product = ImportProduct::query()->where('status', ImportProductStatus::Waiting)->lockForUpdate()->find($id);
        if ($product === null) {
            return;
        }

        $fromFile = $product->problems()->get();
        if ($fromFile->whereIn('column', ['product_number', 'name'])->isNotEmpty()) {
            // We don't know which product it is.
            $product->update(['status' => ImportProductStatus::LeftOut]);

            return;
        }

        $plan = ($this->plan)($product->rows, $product->product_id, $catalog);
        $cells = $fromFile->map(fn (ImportProblem $problem): string => "{$problem->line}.{$problem->column}")->all();
        ImportProblems::save($product, 'check', array_values(array_filter($plan->problems, fn (LineProblem $problem): bool => ! in_array("{$problem->line}.{$problem->column}", $cells, true))));
        $product->update([
            'status' => match (true) {
                $cells !== [] || $plan->problems !== [] => ImportProductStatus::LeftOut,
                $plan->data === null => ImportProductStatus::Unchanged,
                default => ImportProductStatus::Checked,
            },
            'action' => $plan->action,
            'name' => $plan->product->name ?? $product->name,
            'draft' => $plan->missing !== [],
            'missing' => $plan->missing,
            'changed_columns' => $plan->product === null ? [] : $plan->changedColumns,
            'lower_mrps' => $plan->lowerMrps,
            'product_version' => $plan->product?->version,
        ]);
    }
}
