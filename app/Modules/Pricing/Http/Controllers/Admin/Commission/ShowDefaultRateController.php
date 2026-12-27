<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Commission;

use App\Modules\Pricing\Application\Commission\ShowDefaultRate;
use App\Modules\Pricing\Http\Requests\Admin\AllCitiesRequest;
use App\Modules\Pricing\Http\Resources\Settings\DefaultRateResource;

/**
 * @tags Commission
 */
final class ShowDefaultRateController
{
    /**
     * Show the default commission.
     *
     * For every vendor without its own rate. Needs permission finance.commission.view and the "All cities" scope.
     */
    public function __invoke(AllCitiesRequest $request, ShowDefaultRate $show): DefaultRateResource
    {
        return new DefaultRateResource($show());
    }
}
