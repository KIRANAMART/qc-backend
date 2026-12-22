<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Locations;

use App\Http\Api\ProblemException;

/** Business rule errors of vendor locations (problem+json codes). */
final class LocationException extends ProblemException
{
    public static function tooMany(int $limit): self
    {
        return new self(409, 'LOCATION_LIMIT_REACHED', "You can have up to {$limit} locations.");
    }

    public static function changedByOthers(): self
    {
        return new self(409, 'LOCATION_VERSION_CONFLICT', 'This location was changed on another device. Reload it and try again.');
    }

    public static function notReady(): self
    {
        return new self(409, 'LOCATION_NOT_READY', 'Finish setup first: set the opening hours and the delivery area.');
    }

    public static function stockInDarkStores(): self
    {
        return new self(409, 'LOCATION_TAKES_NO_ORDERS', 'Your stock is in our dark stores and we deliver from there, so there is nothing to switch here.');
    }

    public static function switchedOn(): self
    {
        return new self(409, 'LOCATION_SWITCHED_ON', 'This location takes orders. Switch it off first.');
    }

    public static function openOrders(int $count): self
    {
        $orders = $count === 1 ? '1 order is' : "{$count} orders are";

        return new self(409, 'LOCATION_HAS_OPEN_ORDERS', "{$orders} still open at this location. Finish them first, then remove the location.",
            extensions: ['open_orders' => $count]);
    }
}
