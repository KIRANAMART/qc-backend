<?php

declare(strict_types=1);

namespace App\Http\Api;

use App\Support\Geo\GeoPoint;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Where the customer wants the delivery, for pages that depend on it: "X-Delivery-Location: 12.978400,77.640800"
 * (latitude,longitude). A header, so the exact place of a customer never lands in a URL or an access log.
 */
final class DeliveryLocation
{
    public const HEADER = 'X-Delivery-Location';

    public const DESCRIPTION = 'Latitude,longitude of the delivery address. Without it: products and prices of the main store.';

    /** Null when the customer gave no place yet. */
    public static function from(Request $request): ?GeoPoint
    {
        $value = trim((string) $request->header(self::HEADER));
        if ($value === '') {
            return null;
        }

        if (preg_match('/\A(-?\d{1,2}(?:\.\d{1,15})?),\s*(-?\d{1,3}(?:\.\d{1,15})?)\z/', $value, $part) !== 1
            || abs((float) $part[1]) > 90 || abs((float) $part[2]) > 180) {
            throw ValidationException::withMessages([self::HEADER => 'Send latitude,longitude, for example 12.978400,77.640800.']);
        }

        return new GeoPoint((float) $part[1], (float) $part[2]);
    }
}
