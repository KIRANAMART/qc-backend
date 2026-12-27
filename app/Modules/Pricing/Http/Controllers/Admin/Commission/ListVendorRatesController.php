<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Commission;

use App\Modules\Pricing\Application\Commission\ListVendorRates;
use App\Modules\Pricing\Http\Requests\Admin\Commission\ListVendorRatesRequest;
use App\Modules\Pricing\Http\Resources\Settings\VendorRateResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Commission
 */
final class ListVendorRatesController
{
    /**
     * List vendors with their own rate.
     *
     * A to Z, 20 per page (max 100). All other vendors pay the default. Needs permission finance.commission.view and the "All cities"
     * scope.
     */
    public function __invoke(ListVendorRatesRequest $request, ListVendorRates $list): AnonymousResourceCollection
    {
        return VendorRateResource::collection($list($request->words(), $request->cityId(), $request->integer('page', 1), $request->integer('per_page', 20))->withPath($request->url())->withQueryString());
    }
}
