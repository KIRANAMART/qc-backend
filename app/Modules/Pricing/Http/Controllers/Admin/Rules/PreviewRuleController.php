<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Rules;

use App\Modules\Pricing\Application\Rules\PreviewRule;
use App\Modules\Pricing\Http\Requests\Admin\Rules\PreviewRuleRequest;
use App\Modules\Pricing\Http\Resources\RulePreviewResource;

/**
 * @tags Price rules
 */
final class PreviewRuleController
{
    /**
     * Preview a price rule.
     *
     * How many prices a new or changed rule would move, with 3 examples. Nothing is saved. Needs permission pricing.rules.view.
     */
    public function __invoke(PreviewRuleRequest $request, PreviewRule $preview): RulePreviewResource
    {
        return new RulePreviewResource($preview->change($request->saved(), $request->form()));
    }
}
