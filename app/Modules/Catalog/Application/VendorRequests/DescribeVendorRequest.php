<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Application\Listings\DescribeListings;
use App\Modules\Catalog\Application\Media\ImageFiles;
use App\Modules\Catalog\Application\ProductRequests\ListProductRequests;
use App\Modules\Catalog\Application\ProductRequests\RequestAnswers;
use App\Modules\Catalog\Application\Products\LoadProductContext;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequestPhoto;
use App\Modules\Partners\Contracts\VendorShop;

/** A request as its vendor sees it. */
final class DescribeVendorRequest
{
    public function __construct(
        private readonly LoadProductContext $context,
        private readonly ImageFiles $files,
        private readonly DescribeListings $listings,
    ) {}

    public function __invoke(VendorShop $shop, VendorProductRequest $request): VendorRequestView
    {
        $request->load(['sizes', 'photos', 'product.variants', 'previous', 'next']);
        $context = ($this->context)();
        /** @var list<string> $listings */
        $listings = VendorListing::query()->where('vendor_id', $shop->id)->whereIn('variant_id', $request->sizes->pluck('variant_id')->filter())
            ->orderBy('id')->pluck('id')->all();

        return new VendorRequestView(
            request: $request,
            path: ListProductRequests::path($context->tree, $request->category_id),
            food: $context->isFood($request->category_id),
            medicine: $context->isMedicine($request->category_id),
            answers: RequestAnswers::of($request, $context),
            photoUrls: $request->photos->mapWithKeys(fn (VendorProductRequestPhoto $photo): array => [$photo->id => $this->files->privateUrl($photo->storage_key)])->all(),
            listings: $this->listings->many($shop, $listings, $context->tree),
        );
    }
}
