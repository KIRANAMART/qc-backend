<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Domain\Enums\ImportAction;
use App\Modules\Catalog\Domain\Enums\ImportProductStatus;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Domain\Models\ImportProduct;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** GET /admin/v1/catalog/imports/{import}/products: what the import does, or did, with each product. */
final class ListImportProducts
{
    public const SHOW = ['new', 'changed', 'unchanged', 'drafts', 'left_out'];

    /** @return LengthAwarePaginator<int, ImportProduct> */
    public function __invoke(FileJob $job, ?string $show, int $perPage): LengthAwarePaginator
    {
        $going = [ImportProductStatus::Checked, ImportProductStatus::Saved];
        $query = $job->products()->with('problems');

        match ($show) {
            'new' => $query->whereIn('status', $going)->where('action', ImportAction::Create),
            'changed' => $query->whereIn('status', $going)->where('action', ImportAction::Change),
            'drafts' => $query->whereIn('status', $going)->where('draft', true),
            'unchanged' => $query->where('status', ImportProductStatus::Unchanged),
            'left_out' => $query->where('status', ImportProductStatus::LeftOut),
            default => null,
        };

        return $query->paginate($perPage)->withQueryString();
    }
}
