<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Rules;

use App\Modules\Pricing\Application\Rules\CreateRule;
use App\Modules\Pricing\Application\Rules\DescribeRules;
use App\Modules\Pricing\Http\Requests\Admin\Rules\RuleRequest;
use App\Modules\Pricing\Http\Resources\RuleResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Price rules
 */
final class CreateRuleController
{
    /**
     * Add a price rule.
     *
     * Prices change at once; more than 500 change in the background, see progress. Prices set by hand stay. 409 PRICE_RULE_EXISTS
     * when there is one for the same products and stores. 403 for stores outside your cities. Needs permission pricing.rules.create.
     *
     * @status 201
     */
    public function __invoke(RuleRequest $request, CreateRule $create, DescribeRules $describe): JsonResponse
    {
        return (new RuleResource($describe->one($create($request->form()))))->response()->setStatusCode(201);
    }
}
