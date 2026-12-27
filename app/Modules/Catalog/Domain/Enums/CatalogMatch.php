<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** Is a requested product in the catalog already? */
enum CatalogMatch: string
{
    /** A pack size has the same barcode, so it can't become a second product. */
    case SameBarcode = 'same_barcode';
    /** Brand and name look alike. */
    case Similar = 'similar';
    case None = 'none';
}
