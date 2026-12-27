<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Application\Brands\FindBrandsByName;
use App\Modules\Catalog\Application\Categories\CategoryTree;
use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Application\Media\ImageFiles;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequestSize;
use App\Modules\Partners\Contracts\FindsVendorShops;
use Illuminate\Database\Eloquent\Builder;

/** GET /admin/v1/catalog/product-requests. */
final class ListProductRequests
{
    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly FindBrandsByName $brands,
        private readonly FindsVendorShops $shops,
        private readonly ImageFiles $files,
        private readonly CountRequestStatuses $counts,
    ) {}

    public function __invoke(ProductRequestFilters $filters): ProductRequestPage
    {
        $tree = ($this->tree)();
        $direction = $filters->descending() ? 'desc' : 'asc';

        $page = VendorProductRequest::query()
            ->with(['photos', 'product'])
            ->when($filters->status !== null, fn (Builder $query) => $query->where('status', $filters->status))
            ->when($filters->match !== null, fn (Builder $query) => $query->where('match', $filters->match))
            ->when($filters->categoryId !== null, fn (Builder $query) => $query->whereIn('category_id', $tree->idsBelow((string) $filters->categoryId)))
            ->when($filters->search !== null, fn (Builder $query) => $query->where(fn (Builder $any) => $this->search($any, (string) $filters->search)))
            ->orderBy('sent_at', $direction)
            ->orderBy('id', $direction)
            ->paginate($filters->perPage)
            ->withQueryString();

        /** @var list<VendorProductRequest> $requests */
        $requests = array_values($page->items());
        $shops = $this->shops->byIds(array_map(fn (VendorProductRequest $request): string => $request->vendor_id, $requests));
        $brands = ($this->brands)(array_map(fn (VendorProductRequest $request): ?string => $request->brand_name, $requests));

        return new ProductRequestPage(
            $page->setCollection(collect($requests)->map(fn (VendorProductRequest $request): ProductRequestRow => new ProductRequestRow(
                request: $request,
                shop: $shops[$request->vendor_id] ?? null,
                brand: $request->brand_name === null ? null : ($brands[FindBrandsByName::key($request->brand_name)] ?? null),
                path: self::path($tree, $request->category_id),
                photoUrl: ($photo = $request->photos->first()) === null ? null : $this->files->privateUrl($photo->storage_key),
            ))),
            ($this->counts)(),
        );
    }

    /** @return list<string> names from the main category down */
    public static function path(CategoryTree $tree, string $categoryId): array
    {
        $category = $tree->find($categoryId);

        return $category === null ? [] : array_map(fn (Category $step): string => $step->name, $tree->path($category));
    }

    /**
     * Part of the product, brand or shop name, the number (NP-000214), or the start of a barcode.
     *
     * @param  Builder<VendorProductRequest>  $query
     */
    private function search(Builder $query, string $search): void
    {
        $term = addcslashes(mb_strtolower($search), '%_\\');
        $query->whereRaw('lower(name) like ?', ["%{$term}%"])
            ->orWhereRaw('lower(brand_name) like ?', ["%{$term}%"])
            ->orWhereIn('vendor_id', $this->shops->idsByName($search))
            ->orWhereIn('id', VendorProductRequestSize::query()->select('request_id')->where('barcode', 'like', "{$term}%"));

        if (preg_match('/\Anp-0*(\d{1,9})\z/i', $search, $number) === 1) {
            $query->orWhere('number', (int) $number[1]);
        }
    }
}
