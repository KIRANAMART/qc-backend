<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Pricing\Domain\Enums\PriceFileRowStatus;
use App\Modules\Pricing\Domain\Models\PriceFile;
use App\Modules\Pricing\Domain\Models\PriceFileRow;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** GET /admin/v1/pricing/price-files/{price_file}/rows, in the order of the file. */
final class ListPriceFileRows
{
    public function __construct(private readonly FindsPackSizes $packSizes) {}

    /** @return LengthAwarePaginator<int, PriceFileRowView> */
    public function __invoke(PriceFile $file, ?string $show, int $perPage): LengthAwarePaginator
    {
        $page = $file->lines()
            ->when($show === 'problems', fn (Builder $query) => $query->where('status', PriceFileRowStatus::LeftOut))
            ->when($show === 'look_again', fn (Builder $query) => $query->whereNotNull('look_again'))
            ->when($show === 'changes', fn (Builder $query) => $query->whereIn('status', [PriceFileRowStatus::Checked, PriceFileRowStatus::Saved]))
            ->orderBy('line')->orderBy('id')->paginate($perPage)->withQueryString();
        $rows = collect($page->items());
        $packSizes = $this->packSizes->byIds(array_values($rows->pluck('pack_size_id')->filter()->unique()->all()));

        return $page->setCollection($rows->map(fn (PriceFileRow $row): PriceFileRowView => new PriceFileRowView($row, ($packSizes[(string) $row->pack_size_id] ?? null)?->label())));
    }
}
