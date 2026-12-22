<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Locations;

use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Partners\Domain\Models\VendorLocationClosure;

/** A location as plain values, to compare before and after a save and for the audit log. */
final class LocationSnapshot
{
    /** @return array<string, mixed> field of the form => value; the hours have one entry for each weekday */
    public static function of(VendorLocation $location): array
    {
        return [
            'name' => $location->name,
            'building_street' => $location->building_street,
            'area' => $location->area,
            'pincode' => $location->pincode,
            'landmark' => $location->landmark,
            'latitude' => $location->location->latitude,
            'longitude' => $location->location->longitude,
            'contact_name' => $location->contact_name,
            'contact_phone' => $location->contact_phone,
            'radius_km' => $location->radius_km,
            'delivery_minutes' => $location->delivery_minutes,
            ...$location->opening_hours?->describe() ?? [],
            'closures' => array_values($location->currentClosures->map(fn (VendorLocationClosure $closure): string => sprintf('%s: %s to %s',
                $closure->name, $closure->starts_on->toDateString(), $closure->ends_on->toDateString()))->all()),
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return list<string> names of the form fields that differ
     */
    public static function changedFields(array $before, array $after): array
    {
        $fields = [];
        foreach ([...$before, ...$after] as $field => $value) {
            if (($before[$field] ?? null) !== ($after[$field] ?? null)) {
                // monday to sunday are one field in the form.
                $fields[] = str_ends_with($field, 'day') ? 'hours' : $field;
            }
        }

        return array_values(array_unique($fields));
    }
}
