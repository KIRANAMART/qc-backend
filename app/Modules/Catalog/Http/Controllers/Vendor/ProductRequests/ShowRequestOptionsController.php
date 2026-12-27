<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Vendor\ProductRequests;

use App\Modules\Catalog\Application\Products\LoadProductContext;
use App\Modules\Catalog\Http\Resources\Vendor\RequestOptionsResource;

/**
 * @tags My product requests
 */
final class ShowRequestOptionsController
{
    /**
     * Show what the request form offers.
     *
     * Food types, storages, countries, units and limits. Needs permission listings.view.
     */
    public function __invoke(LoadProductContext $context): RequestOptionsResource
    {
        return new RequestOptionsResource($context());
    }
}
