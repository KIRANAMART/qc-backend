<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Prices;

use App\Modules\Pricing\Application\Prices\BackToRule;
use App\Modules\Pricing\Http\Requests\Admin\Prices\BackToRuleRequest;
use App\Modules\Pricing\Http\Resources\ChangedPricesResource;

/**
 * @tags Prices
 */
final class BackToRuleController
{
    /**
     * Go back to the rule.
     *
     * Forgets prices set by hand, up to 100 at once. Always 200: failed names the ones without a rule (PRICE_WITHOUT_RULE).
     * Needs permission pricing.price-list.edit.
     */
    public function __invoke(BackToRuleRequest $request, BackToRule $back): ChangedPricesResource
    {
        return new ChangedPricesResource($back($request->storeId(), $request->packSizeIds()));
    }
}
