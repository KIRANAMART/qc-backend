<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

/** Why products are shown below the results. They get their own heading, so nobody takes them for a result. */
enum MoreReason: string
{
    /** Few results: more from the category of the best one. */
    case SameCategory = 'same_category';
    /** All results are sold out: these can be bought now. */
    case InStock = 'in_stock';
    /** Not sold here: similar ones that are. */
    case Similar = 'similar';
}
