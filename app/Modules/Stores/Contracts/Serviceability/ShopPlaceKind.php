<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Serviceability;

/** Whose products and prices a visitor sees. Only delivers means that the visitor can order. */
enum ShopPlaceKind: string
{
    /** Our store or vendors deliver to the place of the visitor. */
    case Delivers = 'delivers';
    /** The visitor gave no place yet, or we have no store in that city: the main store. */
    case MainStore = 'main_store';
    /** We don't deliver to the place of the visitor: the nearest store of the same city, to look around. */
    case NearestStore = 'nearest_store';
}
