<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** What staff decided about a product request. */
enum ProductRequestDecision: string
{
    case NewProduct = 'new_product';
    case AddedToExisting = 'added_to_existing';
    case Rejected = 'rejected';

    public function status(): ProductRequestStatus
    {
        return $this === self::Rejected ? ProductRequestStatus::Rejected : ProductRequestStatus::Approved;
    }
}
