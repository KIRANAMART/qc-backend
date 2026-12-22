<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Locations;

use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Partners\Domain\Models\VendorLocationClosure;
use App\Modules\Stores\Contracts\Cities\FindsCities;
use App\Support\OpeningHours\ClosedDays;
use App\Support\OpeningHours\ClosedDaysInput;
use App\Support\OpeningHours\OpeningCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/** Rules of the location form that need the vendor or what is saved. Call it with the vendor row locked. */
final class LocationRules
{
    public const MAX_LOCATIONS = 20;

    public function __construct(private readonly FindsCities $cities) {}

    /** @param  VendorLocation|null  $saved  the location that is edited, with currentClosures; null for a new one */
    public function check(Vendor $vendor, LocationData $data, ?VendorLocation $saved = null): void
    {
        $errors = array_filter([
            'name' => $this->nameTaken($vendor, $data->name, $saved) ? 'You already have a location with this name.' : null,
            'latitude' => $this->pinProblem($vendor, $data, $saved),
            ...$this->deliveryProblems($vendor, $data, $saved),
            ...$this->closureProblems($data->closures, $saved),
        ]);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function nameTaken(Vendor $vendor, string $name, ?VendorLocation $saved): bool
    {
        return $vendor->locations()
            ->whereRaw('lower(name) = lower(?)', [$name])
            ->when($saved !== null, fn ($query) => $query->whereKeyNot($saved?->id))
            ->exists();
    }

    /** A pin that was not moved stays valid, also when the city centre moved since. */
    private function pinProblem(Vendor $vendor, LocationData $data, ?VendorLocation $saved): ?string
    {
        if ($saved !== null && $saved->location->equals($data->location)) {
            return null;
        }

        $city = $this->cities->byIds([$vendor->city_id])[$vendor->city_id] ?? null;

        return $city === null || $city->reaches($data->location)
            ? null
            : "This pin is not in {$city->name}. All your locations must be in the city you registered.";
    }

    /** @return array<string, string|null> */
    private function deliveryProblems(Vendor $vendor, LocationData $data, ?VendorLocation $saved): array
    {
        if (! $vendor->delivery_mode->usesOwnLocations()) {
            return ['radius_km' => $data->hasDelivery()
                ? 'Your stock is in our dark stores, so there are no opening hours or delivery area to set.' : null];
        }

        // Else it would stay switched on but take no orders.
        if ($saved?->switched_on === true) {
            return [
                'radius_km' => $data->radiusKm === null ? 'This location takes orders, so it needs a delivery area. Or switch it off first.' : null,
                'hours' => $data->hours === null ? 'This location takes orders, so it needs opening hours. Or switch it off first.' : null,
            ];
        }

        return [];
    }

    /**
     * @param  list<ClosedDays>  $closures
     * @return array<string, string>
     */
    private function closureProblems(array $closures, ?VendorLocation $saved): array
    {
        $today = OpeningCalendar::today();
        $started = $saved === null ? [] : $saved->currentClosures
            ->map(fn (VendorLocationClosure $closure): string => $closure->starts_on->toDateString())->all();
        $errors = [];

        foreach ($closures as $i => $closure) {
            // One that runs now keeps its first day.
            if ($closure->from < $today && ! in_array($closure->from, $started, true)) {
                $errors["closures.{$i}.starts_on"] = 'Pick a day from today up to '.ClosedDaysInput::MAX_DAYS_AHEAD.' days ahead.';

                continue;
            }

            $other = array_find(array_slice($closures, 0, $i),
                fn (ClosedDays $earlier): bool => $earlier->from <= $closure->to && $earlier->to >= $closure->from);
            if ($other !== null) {
                $errors["closures.{$i}.starts_on"] = "{$other->name}, ".self::days($other).', is already in these days. Change the days, or remove that one first.';
            }
        }

        return $errors;
    }

    /** "26 Jan 2027" or "30 Mar 2027 to 1 Apr 2027" */
    private static function days(ClosedDays $closure): string
    {
        $from = CarbonImmutable::parse($closure->from)->format('j M Y');
        $to = CarbonImmutable::parse($closure->to)->format('j M Y');

        return $from === $to ? $from : "{$from} to {$to}";
    }
}
