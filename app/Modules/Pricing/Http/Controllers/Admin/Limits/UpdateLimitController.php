<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Limits;

use App\Modules\Pricing\Application\Limits\ListLimits;
use App\Modules\Pricing\Application\Limits\SaveLimit;
use App\Modules\Pricing\Domain\Models\PriceLimit;
use App\Modules\Pricing\Http\Requests\Admin\Limits\UpdateLimitRequest;
use App\Modules\Pricing\Http\Resources\LimitResource;

/**
 * @tags Vendor price limits
 */
final class UpdateLimitController
{
    /**
     * Change a limit.
     *
     * 409 PRICE_LIMIT_VERSION_CONFLICT. Needs permission pricing.rules.edit and the "All cities" scope.
     */
    public function __invoke(PriceLimit $price_limit, UpdateLimitRequest $request, SaveLimit $save, ListLimits $list): LimitResource
    {
        return new LimitResource($list($save->update($price_limit, (int) $request->validated('max_discount_percent'), (int) $request->validated('version')))[0]);
    }
}
