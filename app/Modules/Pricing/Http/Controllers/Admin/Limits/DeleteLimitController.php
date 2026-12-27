<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Limits;

use App\Modules\Pricing\Application\Limits\SaveLimit;
use App\Modules\Pricing\Domain\Models\PriceLimit;
use App\Modules\Pricing\Http\Requests\Admin\AllCitiesRequest;
use Illuminate\Http\Response;

/**
 * @tags Vendor price limits
 */
final class DeleteLimitController
{
    /**
     * Delete a limit.
     *
     * Then the limit of the category above it counts, or the default. 409 PRICE_LIMIT_IS_DEFAULT for the default itself. Needs
     * permission pricing.rules.delete and the "All cities" scope.
     */
    public function __invoke(AllCitiesRequest $request, PriceLimit $price_limit, SaveLimit $save): Response
    {
        $save->delete($price_limit);

        return response()->noContent();
    }
}
