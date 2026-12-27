<?php

declare(strict_types=1);

namespace App\Support\Observability;

use App\Http\Api\DeliveryLocation;
use Sentry\Event;

/** Takes the exact place of a customer out of what Sentry gets. Set in config/sentry.php. */
final class HideDeliveryLocation
{
    public static function from(Event $event): Event
    {
        $request = $event->getRequest();
        if (is_array($request['headers'] ?? null)) {
            $request['headers'] = array_filter($request['headers'],
                fn (int|string $name): bool => strcasecmp((string) $name, DeliveryLocation::HEADER) !== 0, ARRAY_FILTER_USE_KEY);
            $event->setRequest($request);
        }

        return $event;
    }
}
