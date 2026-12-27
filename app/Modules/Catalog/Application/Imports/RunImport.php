<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Http\Api\ProblemException;
use App\Modules\Catalog\Application\FileJobs\FileJobAudit;
use App\Modules\Catalog\Application\FileJobs\MoveFileJob;
use App\Modules\Catalog\Application\FileJobs\TellStarter;
use App\Modules\Catalog\Application\FileJobs\WorkTime;
use App\Modules\Catalog\Application\Products\CreateProduct;
use App\Modules\Catalog\Application\Products\LoadProductContext;
use App\Modules\Catalog\Application\Products\UpdateProduct;
use App\Modules\Catalog\Domain\Enums\FileJobStatus;
use App\Modules\Catalog\Domain\Enums\ImportProductStatus;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Domain\Models\ImportProduct;
use App\Modules\Catalog\Domain\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Saves the checked products, each in its own transaction together with its line in catalog.import_products. So a run
 * that dies half way goes on where it was, and no product is made twice.
 */
final class RunImport
{
    public function __construct(
        private readonly PlanImportProduct $plan,
        private readonly CreateProduct $create,
        private readonly UpdateProduct $update,
        private readonly LoadProductContext $context,
        private readonly WriteErrorFile $errors,
        private readonly CountImport $count,
        private readonly MoveFileJob $move,
        private readonly FileJobAudit $audit,
        private readonly TellStarter $tell,
    ) {}

    /** @return bool is it finished? */
    public function __invoke(FileJob $job): bool
    {
        $time = new WorkTime($job, FileJobStatus::Running);
        $catalog = new ImportCatalog(($this->context)());

        foreach ($job->products()->where('status', ImportProductStatus::Checked)->pluck('id') as $id) {
            if ($time->isOver()) {
                return false;
            }
            DB::transaction(fn () => $this->import((string) $id, $catalog));
        }

        $hasErrorFile = ($this->errors)($job);
        $done = ($this->move)($job, [FileJobStatus::Running], FileJobStatus::Done, ['finished_at' => now(), 'has_error_file' => $hasErrorFile, 'counts' => ($this->count)($job)]);
        if ($done !== null) {
            $this->audit->finished($done);
            $this->tell->about($done);
        }

        return true;
    }

    private function import(string $id, ImportCatalog $catalog): void
    {
        $row = ImportProduct::query()->where('status', ImportProductStatus::Checked)->lockForUpdate()->find($id);
        if ($row === null) {
            return;
        }

        $plan = ($this->plan)($row->rows, $row->product_id, $catalog);
        $problems = $plan->problems;
        if ($plan->product !== null && $plan->product->version !== $row->product_version) {
            // Staff decided on what the check showed.
            $problems = [new LineProblem($row->first_line, '', '', ($plan->product->updated_by_name ?? 'Someone')." changed {$plan->product->name} after the check. Send these lines again.")];
        }

        $saved = null;
        if ($problems === [] && $plan->data !== null) {
            try {
                $saved = $plan->product === null ? ($this->create)($plan->data) : ($this->update)($plan->product, $plan->data, $plan->product->version);
            } catch (ProblemException $e) {
                // Someone was faster between the plan and the save.
                $lines = new ProductLines($row->rows, $catalog, $plan->product);
                $lines->formProblems($e);
                $problems = $lines->problems();
            }
        }

        ImportProblems::save($row, 'import', $problems);
        $row->update($saved instanceof Product
            ? ['status' => ImportProductStatus::Saved, 'product_id' => $saved->id, 'draft' => $plan->missing !== [], 'missing' => $plan->missing]
            : ['status' => $problems === [] ? ImportProductStatus::Unchanged : ImportProductStatus::LeftOut]);
    }
}
