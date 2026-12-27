<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Rules;

use App\Modules\Pricing\Application\Rules\DescribeRules;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Http\Resources\RuleResource;

/**
 * @tags Price rules
 */
final class ShowRuleController
{
    /**
     * Show a price rule.
     *
     * With its progress while many prices still change. Needs permission pricing.rules.view.
     */
    public function __invoke(PriceRule $price_rule, DescribeRules $describe): RuleResource
    {
        return new RuleResource($describe->one($price_rule));
    }
}
