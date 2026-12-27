<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Http\Api\ProblemException;
use App\Modules\Catalog\Application\Products\LoadProductContext;
use App\Modules\Catalog\Application\Products\PackSizeData;
use App\Modules\Catalog\Application\Products\ProductData;
use App\Modules\Catalog\Application\Products\ProductErrors;
use App\Modules\Catalog\Application\Products\ProductImageData;
use App\Modules\Catalog\Application\Products\ProductTransaction;
use App\Modules\Catalog\Application\Products\SavedProductData;
use App\Modules\Catalog\Application\Products\UpdateProduct;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Enums\ProductRequestDecision;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Enums\SoldAs;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use Throwable;

/**
 * POST /admin/v1/catalog/product-requests/{id}/merge: the product is in the catalog already. The vendor is linked to its
 * pack sizes; missing ones and the vendor's photos can be added. Name, texts and the photos it has stay as they are.
 */
final class MergeIntoProduct
{
    public const MAX_PACK_SIZES = 20;

    public const MAX_IMAGES = 8;

    public function __construct(
        private readonly ProductTransaction $transaction,
        private readonly DecideRequest $decide,
        private readonly VendorOfRequest $vendor,
        private readonly CopyPhotosToLibrary $photos,
        private readonly LoadProductContext $context,
        private readonly UpdateProduct $update,
        private readonly LinkVendorListings $link,
        private readonly TellVendorAboutRequest $tell,
    ) {}

    /** @param  list<SizeChoice>  $choices */
    public function __invoke(VendorProductRequest $request, string $productId, array $choices, bool $addPhotos): VendorProductRequest
    {
        if ($this->decide->isRepeat($request, ProductRequestDecision::AddedToExisting, $productId)) {
            return $request;
        }
        $copies = $addPhotos ? $this->photos->copy($request->photos) : [];

        try {
            $merged = $this->transaction->run(fn (): VendorProductRequest => $this->merge($request, $productId, $choices, $copies));
        } catch (Throwable $e) {
            $this->photos->discard($copies);

            throw $e;
        }
        $this->photos->tidyUp($copies);

        return $merged;
    }

    /**
     * @param  list<SizeChoice>  $choices
     * @param  list<CopiedPhoto>  $copies
     */
    private function merge(VendorProductRequest $request, string $productId, array $choices, array $copies): VendorProductRequest
    {
        $locked = $this->decide->open($request, ProductRequestDecision::AddedToExisting, $productId);
        if ($locked === null) {
            return $request->refresh();
        }

        $product = Product::query()->with(['variants', 'answers', 'images'])->find($productId);
        $this->check($locked, $product, $choices);
        /** @var Product $product */
        if ($product->status !== ProductStatus::Active) {
            throw ProductRequestException::productNotActive($product);
        }
        $shop = $this->vendor->shop($locked);
        $this->vendor->mustBeAllowed($shop, $product->category_id);

        $product = $this->addToProduct($locked, $product, $choices, $this->photos->addToLibrary($copies));

        $variants = $product->variants->values();
        $next = $variants->count() - count(array_filter($choices, fn (SizeChoice $choice): bool => $choice->packSizeId === null));
        $sizes = $locked->sizes->keyBy('id');
        $linked = [];
        foreach ($choices as $choice) {
            // New ones are at the end, in the order of the choices.
            $variantId = $choice->packSizeId ?? $variants[$next++]->id;
            $sizes[$choice->requestSizeId]->update(['variant_id' => $variantId, 'added' => $choice->packSizeId === null]);
            $linked[] = $variantId;
        }
        ($this->link)($locked, $shop, $linked);
        $this->decide->close($locked, ProductRequestDecision::AddedToExisting, $product);
        $this->tell->approved($locked, $product);

        return $locked;
    }

    /** @param  list<SizeChoice>  $choices */
    private function check(VendorProductRequest $locked, ?Product $product, array $choices): void
    {
        $errors = new ProductErrors;
        if ($product === null) {
            $errors->add('product_id', 'This product does not exist any more. Pick another one.');
        } elseif ($product->sold_as !== $locked->sold_as) {
            $errors->add('product_id', $product->sold_as === SoldAs::Loose
                ? 'This product is sold loose, the vendor sells it packed.'
                : 'This product is sold packed, the vendor sells it loose.');
        }

        $chosen = array_map(fn (SizeChoice $choice): string => $choice->requestSizeId, $choices);
        if (count($chosen) !== count(array_unique($chosen)) || array_diff($chosen, $locked->sizes->modelKeys()) !== []) {
            $errors->add('sizes', 'These sizes don\'t fit the request. Reload it and try again.');
        } elseif (count($chosen) < $locked->sizes->count()) {
            $errors->add('sizes', 'Pick what to do with every size the vendor sent.');
        }
        foreach ($choices as $index => $choice) {
            $variant = $choice->packSizeId === null ? null : $product?->variants->firstWhere('id', $choice->packSizeId);
            if ($choice->packSizeId !== null && $variant === null) {
                $errors->add("sizes.{$index}.pack_size_id", 'This size does not belong to the product. Reload it and pick again.');
            } elseif ($variant?->status === CatalogStatus::Hidden) {
                $errors->add("sizes.{$index}.pack_size_id", "{$variant->label()} is hidden. Show it on the product first.");
            }
        }
        $errors->throwIfAny();
    }

    /**
     * Saves the product only when something is new, through the same rules as the product form.
     *
     * @param  list<SizeChoice>  $choices
     * @param  array<string, string>  $added  photo id => image id
     */
    private function addToProduct(VendorProductRequest $locked, Product $product, array $choices, array $added): Product
    {
        $data = SavedProductData::of($product, ($this->context)());
        $sizes = $locked->sizes->keyBy('id');
        $newSizes = [];
        $places = [];
        foreach ($choices as $index => $choice) {
            if ($choice->packSizeId === null) {
                $size = $sizes[$choice->requestSizeId];
                $places[count($data->packSizes) + count($newSizes)] = $index;
                $newSizes[] = new PackSizeData(null, $size->size, $size->unit, $size->mrp_paise, null, $size->barcode, CatalogStatus::Active, []);
            }
        }
        $has = array_map(fn (ProductImageData $image): string => $image->imageId, $data->images);
        // In the order the vendor sent them.
        $inOrder = array_filter(array_map(fn (string $photoId): ?string => $added[$photoId] ?? null, $locked->photos->modelKeys()));
        $newImages = array_map(fn (string $id): ProductImageData => new ProductImageData($id, null, null), array_values(array_unique(array_diff($inOrder, $has))));

        if ($newSizes === [] && $newImages === []) {
            return $product;
        }

        $data = $data->with(['packSizes' => [...$data->packSizes, ...$newSizes], 'images' => [...$data->images, ...$newImages]]);
        $this->checkRoom($data);

        try {
            return ($this->update)($product, $data, $product->version)->load('variants');
        } catch (ProblemException $e) {
            throw $this->inTermsOfTheDialog($e, $places);
        }
    }

    private function checkRoom(ProductData $data): void
    {
        $errors = new ProductErrors;
        if (count($data->packSizes) > self::MAX_PACK_SIZES) {
            $errors->add('sizes', 'A product has up to '.self::MAX_PACK_SIZES.' pack sizes.');
        }
        if (count($data->images) > self::MAX_IMAGES) {
            $errors->add('add_photos', 'A product has up to '.self::MAX_IMAGES.' images. Leave the vendor\'s photos out, or remove some first.');
        }
        $errors->throwIfAny();
    }

    /**
     * pack_sizes.3.barcode of the product form is sizes.1.barcode here.
     *
     * @param  array<int, int>  $places  place in the product => place in the choices
     */
    private function inTermsOfTheDialog(ProblemException $e, array $places): ProblemException
    {
        $rename = function (array $row) use ($places): array {
            if (preg_match('/\Apack_sizes\.(\d+)\.(.+)\z/', (string) $row['field'], $match) === 1 && isset($places[(int) $match[1]])) {
                $row['field'] = "sizes.{$places[(int) $match[1]]}.{$match[2]}";
            }

            return $row;
        };

        return new ProblemException($e->getStatusCode(), $e->problemCode(), $e->getMessage(), $e->getHeaders(), array_map(
            fn (mixed $value): mixed => is_array($value) && array_is_list($value) && isset($value[0]['field']) ? array_map($rename, $value) : $value,
            $e->extensions(),
        ));
    }
}
