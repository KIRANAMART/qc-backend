<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Rules;

use App\Modules\Pricing\Application\Rules\DescribeRules;
use App\Modules\Pricing\Application\Rules\UpdateRule;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Http\Requests\Admin\Rules\UpdateRuleRequest;
use App\Modules\Pricing\Http\Resources\RuleResource;

/**
 * @tags Price rules
 */
final class UpdateRuleController
{
    /**
     * Change a price rule.
     *
     * Send the whole form; also to switch it on or off. Prices it no longer sets go to the next rule that fits, or stay as set by
     * hand. 409 PRICE_RULE_VERSION_CONFLICT or PRICE_RULE_EXISTS. Needs permission pricing.rules.edit.
     */
    public function __invoke(PriceRule $price_rule, UpdateRuleRequest $request, UpdateRule $update, DescribeRules $describe): RuleResource
    {
        return new RuleResource($describe->one($update($price_rule, $request->form(), (int) $request->validated('version'))));
    }
}
