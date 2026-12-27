<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Rules;

use App\Modules\Pricing\Application\Rules\DeleteRule;
use App\Modules\Pricing\Domain\Models\PriceRule;
use Illuminate\Http\Response;

/**
 * @tags Price rules
 */
final class DeleteRuleController
{
    /**
     * Delete a price rule.
     *
     * Its prices go to the next rule that fits, or stay as set by hand. Look at the removal preview first. Needs permission
     * pricing.rules.delete.
     */
    public function __invoke(PriceRule $price_rule, DeleteRule $delete): Response
    {
        $delete($price_rule);

        return response()->noContent();
    }
}
