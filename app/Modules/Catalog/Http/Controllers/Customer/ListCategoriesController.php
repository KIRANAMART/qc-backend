<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Customer;

use App\Modules\Catalog\Application\Categories\ListCustomerCategories;
use App\Modules\Catalog\Http\Resources\CustomerCategoryResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Catalog
 */
final class ListCategoriesController
{
    /**
     * List the category tree.
     *
     * Active categories in shop order, up to 3 levels deep. The same tree for every city; it does not say what is in
     * stock near the customer. No login needed.
     *
     * @unauthenticated
     *
     * @return AnonymousResourceCollection<CustomerCategoryResource>
     */
    public function __invoke(ListCustomerCategories $list): AnonymousResourceCollection
    {
        return CustomerCategoryResource::collection($list());
    }
}
