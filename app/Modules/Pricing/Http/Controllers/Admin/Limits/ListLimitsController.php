<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Limits;

use App\Modules\Pricing\Application\Limits\ListLimits;
use App\Modules\Pricing\Http\Resources\LimitResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Vendor price limits
 */
final class ListLimitsController
{
    /**
     * List the limits for vendors.
     *
     * The largest discount vendors may give, the default first. The closest category with a limit counts; a brand can be stricter.
     * Needs permission pricing.rules.view.
     */
    public function __invoke(ListLimits $list): AnonymousResourceCollection
    {
        return LimitResource::collection($list());
    }
}
