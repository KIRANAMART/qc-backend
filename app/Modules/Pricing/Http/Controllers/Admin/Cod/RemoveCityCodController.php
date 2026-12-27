<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Cod;

use App\Modules\Pricing\Application\Cod\ListCodSettings;
use App\Modules\Pricing\Application\Cod\RemoveCityCod;
use App\Modules\Pricing\Http\Requests\Admin\Settings\RemoveSettingRequest;
use App\Modules\Pricing\Http\Resources\Settings\CodResource;

/**
 * @tags Cash on delivery
 */
final class RemoveCityCodController
{
    /**
     * Use the default for cash on delivery in a city.
     *
     * Removes its own setting. 409 SETTING_VERSION_CONFLICT or COD_NEEDS_ONLINE_PAYMENT. Needs permission pricing.fees.edit for this
     * city.
     */
    public function __invoke(string $city_id, RemoveSettingRequest $request, RemoveCityCod $remove, ListCodSettings $list): CodResource
    {
        $cityId = strtolower($city_id);
        $remove($cityId, $request->version(), $request->note());

        return new CodResource($list->one($cityId));
    }
}
