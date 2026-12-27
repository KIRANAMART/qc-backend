<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Application\Brands\FindBrandsByName;
use App\Modules\Catalog\Application\Media\SummarizeImages;
use App\Modules\Catalog\Application\Products\PackSizeRules;
use App\Modules\Catalog\Domain\Enums\CatalogMatch;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequestSize;

/**
 * Catalog products that may be the requested one, best first: the same barcode, the same brand with a name that looks
 * alike, or nearly the same name in the same category. Hidden products and drafts count too.
 */
final class FindCatalogMatches
{
    private const MAX = 3;

    private const SAME_BRAND = 0.6;

    private const SAME_CATEGORY = 0.8;

    public function __construct(
        private readonly FindBrandsByName $brands,
        private readonly SummarizeImages $images,
    ) {}

    /** @return list<ProductMatch> */
    public function __invoke(VendorProductRequest $request): array
    {
        $byBarcode = $this->withSameBarcode($request);
        $ids = array_slice([...$byBarcode, ...array_diff($this->withSimilarName($request), $byBarcode)], 0, self::MAX);
        $products = Product::query()->with(['brand', 'variants', 'images.image'])->findMany($ids)->keyBy('id');

        $matches = [];
        foreach ($ids as $id) {
            /** @var Product $product */
            $product = $products[$id];
            $main = $product->images->first()?->image;
            $matches[] = new ProductMatch(
                $product,
                in_array($id, $byBarcode, true) ? CatalogMatch::SameBarcode : CatalogMatch::Similar,
                $this->fittingSizes($request, $product),
                $main === null ? null : $this->images->one($main),
            );
        }

        return $matches;
    }

    /** Also saves the answer on the request, for the badge and the filter of the list. Vendors sending one call it too (KAN-371). */
    public function refresh(VendorProductRequest $request): void
    {
        $this->remember($request, $this($request));
    }

    /** @param  list<ProductMatch>  $matches */
    public function remember(VendorProductRequest $request, array $matches): void
    {
        $kind = $matches[0]->kind ?? CatalogMatch::None;
        if ($kind !== $request->match) {
            $request->match = $kind;
            // Only the badge: the decision columns may be changing in another request right now.
            VendorProductRequest::query()->whereKey($request->id)->toBase()->update(['match' => $kind->value]);
            $request->syncOriginalAttribute('match');
        }
    }

    /** @return list<string> product ids, most shared barcodes first */
    private function withSameBarcode(VendorProductRequest $request): array
    {
        $codes = $request->sizes->pluck('barcode')->filter()->map(fn (string $code): string => PackSizeRules::barcodeKey($code))->values()->all();

        return $codes === [] ? [] : array_values(ProductVariant::query()
            ->whereIn(ProductVariant::query()->raw("lpad(barcode, 14, '0')"), $codes)
            ->groupBy('product_id')->orderByRaw('count(*) desc, product_id')->pluck('product_id')->all());
    }

    /** @return list<string> product ids, best first */
    private function withSimilarName(VendorProductRequest $request): array
    {
        $brand = $request->brand_name === null ? null : (($this->brands)([$request->brand_name])[FindBrandsByName::key($request->brand_name)] ?? null);
        // A few hundred names at most, so they are compared here.
        $candidates = Product::query()->toBase()->select(['id', 'name', 'brand_id'])
            ->where(fn ($query) => $query->where('category_id', $request->category_id)
                ->when($brand !== null, fn ($q) => $q->orWhere('brand_id', $brand?->id)))
            ->get();

        $scores = [];
        foreach ($candidates as $candidate) {
            $sameBrand = $brand !== null && $candidate->brand_id === $brand->id;
            $score = NameLikeness::between($request->name, (string) $candidate->name, $request->brand_name);
            if ($score >= ($sameBrand ? self::SAME_BRAND : self::SAME_CATEGORY)) {
                $scores[(string) $candidate->id] = $score + ($sameBrand ? 1 : 0);
            }
        }
        arsort($scores);

        return array_map(strval(...), array_keys(array_slice($scores, 0, self::MAX, true)));
    }

    /** @return list<array{request_size_id: string, pack_size_id: string, same: 'barcode'|'size'}> */
    private function fittingSizes(VendorProductRequest $request, Product $product): array
    {
        $rows = [];
        foreach ($request->sizes as $size) {
            /** @var VendorProductRequestSize $size */
            $byBarcode = $size->barcode === null ? null : $product->variants->first(fn (ProductVariant $variant): bool => $variant->barcode !== null
                && PackSizeRules::barcodeKey($variant->barcode) === PackSizeRules::barcodeKey((string) $size->barcode));
            $variant = $byBarcode ?? $product->variants->first(fn (ProductVariant $variant): bool => $variant->unit->amount($variant->size) === $size->unit->amount($size->size));
            if ($variant !== null) {
                $rows[] = ['request_size_id' => $size->id, 'pack_size_id' => $variant->id, 'same' => $byBarcode === null ? 'size' : 'barcode'];
            }
        }

        return $rows;
    }
}
