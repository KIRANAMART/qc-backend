<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** Which products are asked for the attribute. Food only is for built in attributes. */
enum AttributeUse: string
{
    case AllCategories = 'all_categories';
    case MainCategories = 'main_categories';
    case FoodOnly = 'food_only';

    /** @return list<self> what staff can pick for their own attributes */
    public static function forOwn(): array
    {
        return [self::AllCategories, self::MainCategories];
    }
}
