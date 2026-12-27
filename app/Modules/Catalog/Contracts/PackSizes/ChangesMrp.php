<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\PackSizes;

/** Lets Pricing put a new printed MRP in the catalog after staff checked the photo of a vendor (KAN-441). */
interface ChangesMrp
{
    /** Like the product form: with an audit entry and an event, in the name of the signed-in staff member. */
    public function to(string $packSizeId, int $mrpPaise): void;
}
