<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Application\Brands\FindBrandsByName;
use App\Modules\Catalog\Application\Media\ImageFiles;
use App\Modules\Catalog\Application\Products\LoadProductContext;
use App\Modules\Catalog\Application\Products\ProductContext;
use App\Modules\Catalog\Domain\Enums\AttributeType;
use App\Modules\Catalog\Domain\Enums\ProductRequestStatus;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequestPhoto;

/** GET /admin/v1/catalog/product-requests/{id}. Looks for matches again while the request waits. */
final class DescribeProductRequest
{
    public function __construct(
        private readonly LoadProductContext $context,
        private readonly VendorOfRequest $vendor,
        private readonly FindBrandsByName $brands,
        private readonly FindCatalogMatches $matches,
        private readonly ImageFiles $files,
    ) {}

    public function __invoke(VendorProductRequest $request): ProductRequestView
    {
        $request->load(['sizes', 'photos', 'product.variants', 'previous', 'next']);
        $context = ($this->context)();
        $matches = [];
        if ($request->status === ProductRequestStatus::Waiting) {
            $matches = ($this->matches)($request);
            $this->matches->remember($request, $matches);
        }
        $ofShop = VendorProductRequest::query()->toBase()->where('vendor_id', $request->vendor_id)
            ->selectRaw("count(*) as sent, count(*) filter (where status = 'approved') as approved")->first();

        return new ProductRequestView(
            request: $request,
            shop: $this->vendor->shop($request),
            sentByShop: (int) ($ofShop->sent ?? 0),
            approvedOfShop: (int) ($ofShop->approved ?? 0),
            brand: $request->brand_name === null ? null : (($this->brands)([$request->brand_name])[FindBrandsByName::key($request->brand_name)] ?? null),
            path: ListProductRequests::path($context->tree, $request->category_id),
            food: $context->isFood($request->category_id),
            medicine: $context->isMedicine($request->category_id),
            answers: $this->answers($request, $context),
            photoUrls: $request->photos->mapWithKeys(fn (VendorProductRequestPhoto $photo): array => [$photo->id => $this->files->privateUrl($photo->storage_key)])->all(),
            matches: $matches,
            listings: VendorListing::query()->where('product_request_id', $request->id)->count(),
        );
    }

    /**
     * What the vendor answered, in the shape the product form sends, so it can be filled in.
     *
     * @return list<array{attribute_id: string, code: string, name: string, value: string|int, display: string}>
     */
    private function answers(VendorProductRequest $request, ProductContext $context): array
    {
        $rows = [];
        foreach ($context->askedIn($request->category_id) as $attribute) {
            $answer = $attribute->built_in && in_array($attribute->code, VendorProductRequest::ANSWERS, true) ? $request->getAttribute($attribute->code) : null;
            $choice = $attribute->type === AttributeType::Choice ? $attribute->values->firstWhere('code', $answer) : null;
            if ($answer === null || ($attribute->type === AttributeType::Choice && $choice === null)) {
                continue;
            }
            $rows[] = [
                'attribute_id' => $attribute->id,
                'code' => $attribute->code,
                'name' => $attribute->name,
                'value' => $choice->id ?? $answer,
                'display' => $choice->label ?? trim("{$answer} {$attribute->unit}"),
            ];
        }

        return $rows;
    }
}
