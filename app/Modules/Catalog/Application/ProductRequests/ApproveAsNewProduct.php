<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Application\Products\CreateProduct;
use App\Modules\Catalog\Application\Products\ProductData;
use App\Modules\Catalog\Application\Products\ProductErrors;
use App\Modules\Catalog\Application\Products\ProductImageData;
use App\Modules\Catalog\Application\Products\ProductTransaction;
use App\Modules\Catalog\Domain\Enums\ProductRequestDecision;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use Throwable;

/**
 * POST /admin/v1/catalog/product-requests/{id}/approve: photos, product, listings of the vendor and the decision in one
 * transaction, so all of it happens exactly once or not at all.
 */
final class ApproveAsNewProduct
{
    public function __construct(
        private readonly ProductTransaction $transaction,
        private readonly DecideRequest $decide,
        private readonly VendorOfRequest $vendor,
        private readonly CopyPhotosToLibrary $photos,
        private readonly CreateProduct $create,
        private readonly LinkVendorListings $link,
        private readonly TellVendorAboutRequest $tell,
    ) {}

    /**
     * @param  ProductData  $data  the checked form; an image id may also be the id of a photo of the request
     * @param  array<int, string>  $sentSizes  place in $data->packSizes => size of the request it is
     */
    public function __invoke(VendorProductRequest $request, ProductData $data, array $sentSizes): VendorProductRequest
    {
        if ($this->decide->isRepeat($request, ProductRequestDecision::NewProduct)) {
            return $request;
        }
        $this->checkSentSizes($request, $sentSizes);

        $picked = array_map(fn (ProductImageData $image): string => $image->imageId, $data->images);
        $copies = $this->photos->copy($request->photos->whereIn('id', $picked));

        try {
            $approved = $this->transaction->run(fn (): VendorProductRequest => $this->approve($request, $data, $sentSizes, $copies));
        } catch (Throwable $e) {
            $this->photos->discard($copies);

            throw $e;
        }
        $this->photos->tidyUp($copies);

        return $approved;
    }

    /**
     * @param  array<int, string>  $sentSizes
     * @param  list<CopiedPhoto>  $copies
     */
    private function approve(VendorProductRequest $request, ProductData $data, array $sentSizes, array $copies): VendorProductRequest
    {
        $locked = $this->decide->open($request, ProductRequestDecision::NewProduct);
        if ($locked === null) {
            return $request->refresh();
        }
        $shop = $this->vendor->shop($locked);
        $this->vendor->mustBeAllowed($shop, $data->categoryId);

        $product = ($this->create)($data->with(['images' => $this->images($data, $this->photos->addToLibrary($copies))]));

        $variants = $product->variants->values();
        $sizes = $locked->sizes->keyBy('id');
        $linked = [];
        foreach ($sentSizes as $index => $sizeId) {
            $variantId = $variants[$index]->id;
            $sizes[$sizeId]->update(['variant_id' => $variantId, 'added' => true]);
            $linked[] = $variantId;
        }
        ($this->link)($locked, $shop, $linked);
        $this->decide->close($locked, ProductRequestDecision::NewProduct, $product);
        $this->tell->approved($locked, $product);

        return $locked;
    }

    /**
     * @param  array<string, string>  $added  photo id => image id
     * @return list<ProductImageData>
     */
    private function images(ProductData $data, array $added): array
    {
        $errors = new ProductErrors;
        $seen = [];
        $images = [];
        foreach ($data->images as $index => $image) {
            $id = $added[$image->imageId] ?? $image->imageId;
            if (isset($seen[$id])) {
                $errors->add("images.{$index}.image_id", 'This is the same picture as another one in the list. Remove it.');
            }
            $seen[$id] = true;
            $images[] = new ProductImageData($id, $image->packSizeIndex, $image->altText);
        }
        $errors->throwIfAny();

        return $images;
    }

    /** @param  array<int, string>  $sentSizes */
    private function checkSentSizes(VendorProductRequest $request, array $sentSizes): void
    {
        $errors = new ProductErrors;
        if ($sentSizes === []) {
            $errors->add('pack_sizes', 'Keep at least one size the vendor sent, or it has nothing to sell.');
        }
        $seen = [];
        foreach ($sentSizes as $index => $sizeId) {
            if (! $request->sizes->contains('id', $sizeId)) {
                $errors->add("pack_sizes.{$index}.request_size_id", 'This size is not in the request. Reload it and try again.');
            } elseif (isset($seen[$sizeId])) {
                $errors->add("pack_sizes.{$index}.request_size_id", 'This size of the vendor is used twice.');
            }
            $seen[$sizeId] = true;
        }
        $errors->throwIfAny();
    }
}
