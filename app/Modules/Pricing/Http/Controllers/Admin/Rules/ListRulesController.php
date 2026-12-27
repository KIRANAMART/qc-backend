<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Controllers\Admin\Rules;

use App\Modules\Pricing\Application\Rules\ListRules;
use App\Modules\Pricing\Http\Resources\RuleResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Price rules
 */
final class ListRulesController
{
    /**
     * List the price rules.
     *
     * The ones that win first: brand before category before all products, the closest category first; then one store before a city
     * before all stores. Rules of cities you don't work in are left out. Needs permission pricing.rules.view.
     */
    public function __invoke(ListRules $list): AnonymousResourceCollection
    {
        return RuleResource::collection($list());
    }
}
