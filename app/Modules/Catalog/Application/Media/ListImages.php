<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Enums\ImageStatus;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** GET /admin/v1/catalog/media, newest first. */
final class ListImages
{
    public function __construct(
        private readonly DescribeImages $describe,
        private readonly FindImageUses $uses,
    ) {}

    /** @return LengthAwarePaginator<int, ImageView> */
    public function __invoke(ImageFilters $filters): LengthAwarePaginator
    {
        $query = Image::query()->when($filters->search !== null, fn (Builder $query) => $this->search($query, (string) $filters->search));

        match ($filters->show) {
            'in_use' => $query->whereIn('id', $this->uses->links()),
            'unused' => $query->whereNotIn('id', $this->uses->links()),
            'no_alt_text' => $query->whereNull('alt_text'),
            'failed' => $query->where('status', ImageStatus::Failed),
            default => null,
        };

        $page = $query->orderByDesc('created_at')->orderByDesc('id')->paginate($filters->perPage)->withQueryString();

        return $page->setCollection(collect($this->describe->many(array_values($page->items()))));
    }

    /**
     * Part of the file name, alt text or product name, or the start of a SKU.
     *
     * @param  Builder<Image>  $query
     */
    private function search(Builder $query, string $search): void
    {
        $term = addcslashes(mb_strtolower($search), '%_\\');
        $products = Product::query()->select('id')
            ->whereRaw('lower(name) like ?', ["%{$term}%"])
            ->orWhereIn('id', ProductVariant::query()->select('product_id')->whereRaw('lower(sku) like ?', ["{$term}%"]));

        $query->where(fn (Builder $q) => $q
            ->whereRaw('lower(file_name) like ?', ["%{$term}%"])
            ->orWhereRaw('lower(alt_text) like ?', ["%{$term}%"])
            ->orWhereExists(fn ($link) => $link->selectRaw('1')->from('catalog.product_images as pi')
                ->whereColumn('pi.image_id', 'catalog.images.id')
                ->whereIn('pi.product_id', $products)));
    }
}
