<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Rules;

use App\Modules\Pricing\Application\Rules\PreviewRule;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Http\Resources\RulePreviewResource;

/**
 * @tags Price rules
 */
final class PreviewRuleRemovalController
{
    /**
     * Preview deleting a price rule.
     *
     * Which rules take over, and how many prices would stay as set by hand. Needs permission pricing.rules.view.
     */
    public function __invoke(PriceRule $price_rule, PreviewRule $preview): RulePreviewResource
    {
        return new RulePreviewResource($preview->removal($price_rule));
    }
}
