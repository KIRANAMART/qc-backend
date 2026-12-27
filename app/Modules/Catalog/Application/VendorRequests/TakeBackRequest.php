<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Application\Listings\ListingAudit;
use App\Modules\Catalog\Domain\Enums\ProductRequestStatus;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Support\Facades\DB;

/** The vendor takes a request back before we decide. A decision at the same moment waits for the row lock (DecideRequest). */
final class TakeBackRequest
{
    public function __construct(
        private readonly CurrentVendorUser $user,
        private readonly ListingAudit $audit,
    ) {}

    public function __invoke(VendorShop $shop, VendorProductRequest $request): VendorProductRequest
    {
        return DB::transaction(function () use ($shop, $request): VendorProductRequest {
            $locked = VendorProductRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($locked->status === ProductRequestStatus::Withdrawn) {
                return $locked;
            }
            if ($locked->status !== ProductRequestStatus::Waiting) {
                throw VendorRequestException::alreadyDecided($locked);
            }

            $locked->fill([
                'status' => ProductRequestStatus::Withdrawn,
                'withdrawn_by_id' => $this->user->id(),
                'withdrawn_by_name' => $this->user->name(),
                'withdrawn_at' => now(),
            ])->save();
            $this->audit->record('product_request.withdrawn', 'product_request', $locked->id, $shop,
                ['status' => ProductRequestStatus::Waiting->value], ['status' => $locked->status->value, 'number' => $locked->displayNumber()]);

            return $locked;
        });
    }
}
