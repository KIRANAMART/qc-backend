<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Cod;

use App\Modules\Pricing\Application\Cod\ListCodSettings;
use App\Modules\Pricing\Application\Cod\SaveCodSetting;
use App\Modules\Pricing\Http\Requests\Admin\Cod\SaveCodRequest;
use App\Modules\Pricing\Http\Resources\Settings\CodResource;

/**
 * @tags Cash on delivery
 */
final class SaveDefaultCodController
{
    /**
     * Change the default for cash on delivery.
     *
     * For every city without its own setting. 409 SETTING_VERSION_CONFLICT, or COD_NEEDS_ONLINE_PAYMENT: cash can't go off before online
     * payment is live. Needs permission pricing.fees.edit and the "All cities" scope.
     */
    public function __invoke(SaveCodRequest $request, SaveCodSetting $save, ListCodSettings $list): CodResource
    {
        $save(null, $request->boolean('enabled'), $request->integer('max_order_paise'), $request->version(), $request->note());

        return new CodResource($list->one(null));
    }
}
