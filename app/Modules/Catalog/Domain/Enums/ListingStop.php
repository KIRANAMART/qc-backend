<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** Why a listing is stopped: the first reason that fits. */
enum ListingStop: string
{
    /** Our staff hid the product, pack size, brand or category. */
    case Product = 'product';
    case PackSize = 'pack_size';
    case Brand = 'brand';
    case Category = 'category';
    /** The vendor is not registered for this product group (any more). */
    case ProductGroup = 'product_group';
    /** Medicines need a valid drug licence. */
    case DrugLicence = 'drug_licence';
}
