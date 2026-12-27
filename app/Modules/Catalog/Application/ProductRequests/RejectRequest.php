<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Domain\Enums\ProductRequestDecision;
use App\Modules\Catalog\Domain\Enums\ProductRequestRejectReason;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/catalog/product-requests/{id}/reject: nothing changes in the catalog, the vendor reads why. */
final class RejectRequest
{
    public function __construct(
        private readonly DecideRequest $decide,
        private readonly TellVendorAboutRequest $tell,
    ) {}

    public function __invoke(VendorProductRequest $request, ProductRequestRejectReason $reason, ?string $message): VendorProductRequest
    {
        return DB::transaction(function () use ($request, $reason, $message): VendorProductRequest {
            $locked = $this->decide->open($request, ProductRequestDecision::Rejected);
            if ($locked === null) {
                return $request->refresh();
            }

            $this->decide->close($locked, ProductRequestDecision::Rejected, reason: $reason, message: $message);
            $this->tell->rejected($locked, $reason);

            return $locked;
        });
    }
}
