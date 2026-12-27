<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Http\Api\ProblemException;
use App\Modules\Catalog\Domain\Enums\ListingStop;

/** Business rule errors of vendor listings (docs/vendor-listings.md). */
final class ListingException extends ProblemException
{
    public static function notFound(): self
    {
        return new self(404, 'NOT_FOUND', 'This product is not in your list any more.');
    }

    public static function productNotOnSale(string $name): self
    {
        return new self(409, 'PRODUCT_NOT_ON_SALE', "{$name} was just taken out of the catalog. Nothing was added.");
    }

    public static function groupNotAllowed(string $category): self
    {
        return new self(403, 'VENDOR_GROUP_NOT_ALLOWED', "You are not registered to sell products of {$category}. Call partner support to add this group.");
    }

    public static function drugLicence(): self
    {
        return new self(403, 'DRUG_LICENCE_NOT_VALID', 'Medicines need a valid drug licence. Call partner support to send a new one.');
    }

    public static function tooMany(int $max): self
    {
        return new self(409, 'LISTING_LIMIT_REACHED', 'You can have up to '.number_format($max).' products. Remove some first.');
    }

    public static function stopped(ListingStop $reason): self
    {
        return new self(409, 'LISTING_STOPPED', match ($reason) {
            ListingStop::ProductGroup => 'You are not registered for this kind of product any more, so it can\'t go on sale.',
            ListingStop::DrugLicence => 'Your drug licence has ended, so medicines can\'t go on sale.',
            default => 'We took this product off sale. It comes back by itself when we allow it again.',
        }, extensions: ['stopped_because' => $reason->value]);
    }

    public static function openOrders(int $count): self
    {
        $orders = $count === 1 ? '1 open order has' : "{$count} open orders have";

        return new self(409, 'LISTING_HAS_OPEN_ORDERS', "{$orders} this product. Finish them first. You can pause it now, so no new orders come in.",
            extensions: ['open_orders' => $count]);
    }

    public static function noLocations(): self
    {
        return new self(409, 'LISTING_WITHOUT_LOCATION', 'Your stock is in our dark stores, so your products have no location to copy to.');
    }
}
