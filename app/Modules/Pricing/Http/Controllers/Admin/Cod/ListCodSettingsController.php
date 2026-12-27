<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Cod;

use App\Modules\Pricing\Application\Cod\ListCodSettings;
use App\Modules\Pricing\Http\Resources\Settings\CodResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Cash on delivery
 */
final class ListCodSettingsController
{
    /**
     * List cash on delivery.
     *
     * The default first, then every city A to Z. Staff see only their cities. Needs permission pricing.fees.view.
     */
    public function __invoke(ListCodSettings $list): AnonymousResourceCollection
    {
        return CodResource::collection($list());
    }
}
