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
final class SaveCityCodController
{
    /**
     * Change cash on delivery in a city.
     *
     * Version 0 gives the city its own setting. Orders that are placed already stay as they are. 409 SETTING_VERSION_CONFLICT or
     * COD_NEEDS_ONLINE_PAYMENT. Needs permission pricing.fees.edit for this city.
     */
    public function __invoke(string $city_id, SaveCodRequest $request, SaveCodSetting $save, ListCodSettings $list): CodResource
    {
        $cityId = strtolower($city_id);
        $save($cityId, $request->boolean('enabled'), $request->integer('max_order_paise'), $request->version(), $request->note());

        return new CodResource($list->one($cityId));
    }
}
