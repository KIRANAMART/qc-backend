<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Commission;

use App\Modules\Pricing\Application\Commission\SetDefaultRate;
use App\Modules\Pricing\Application\Commission\ShowDefaultRate;
use App\Modules\Pricing\Http\Requests\Admin\Commission\SaveRateRequest;
use App\Modules\Pricing\Http\Resources\Settings\DefaultRateResource;

/**
 * @tags Commission
 */
final class SaveDefaultRateController
{
    /**
     * Change the default commission.
     *
     * Counts for orders placed from now on; older orders keep their rate. The owners of all vendors without their own rate get an SMS and
     * an email. 409 SETTING_VERSION_CONFLICT. Needs permission finance.commission.edit and the "All cities" scope.
     */
    public function __invoke(SaveRateRequest $request, SetDefaultRate $set, ShowDefaultRate $show): DefaultRateResource
    {
        $set($request->bps(), $request->version(), $request->note());

        return new DefaultRateResource($show());
    }
}
