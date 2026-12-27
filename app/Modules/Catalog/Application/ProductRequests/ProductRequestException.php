<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Http\Api\ProblemException;
use App\Modules\Catalog\Domain\Enums\ProductRequestStatus;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;

/** Business rule errors of product requests (docs/product-requests.md). */
final class ProductRequestException extends ProblemException
{
    public static function alreadyDecided(VendorProductRequest $request): self
    {
        if ($request->status === ProductRequestStatus::Withdrawn) {
            return new self(409, 'PRODUCT_REQUEST_WITHDRAWN', 'The vendor took this request back. Nothing you did was saved.');
        }

        return new self(409, 'PRODUCT_REQUEST_ALREADY_DECIDED', ($request->decided_by_name ?? 'Someone else').' already decided this request. Nothing you did was saved.',
            extensions: ['request_status' => $request->status->value, 'decided_by' => $request->decided_by_name, 'decided_at' => $request->decided_at?->toIso8601String()]);
    }

    public static function productNotActive(Product $product): self
    {
        return new self(409, 'PRODUCT_NOT_ACTIVE', "{$product->name} is not on sale. Make it active first, then add the vendor to it.");
    }

    public static function vendorMayNotSell(string $shop, string $category): self
    {
        return new self(409, 'VENDOR_GROUP_NOT_ALLOWED', "{$shop} is not registered to sell products of {$category}.");
    }
}
