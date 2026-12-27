<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Vendor;

use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Pricing\Domain\Models\MrpRequest;
use App\Modules\Pricing\Http\Requests\PageRequest;
use App\Modules\Pricing\Http\Resources\Vendor\OwnMrpRequestResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags My prices
 */
final class ListOwnMrpRequestsController
{
    /**
     * List my requests for a new MRP.
     *
     * Newest first, 20 per page (max 100). Needs permission prices.view.
     */
    public function __invoke(PageRequest $request, CurrentVendorUser $user): AnonymousResourceCollection
    {
        return OwnMrpRequestResource::collection(MrpRequest::query()->where('vendor_id', $user->vendorId())->orderByDesc('number')->paginate($request->perPage())->withQueryString());
    }
}
