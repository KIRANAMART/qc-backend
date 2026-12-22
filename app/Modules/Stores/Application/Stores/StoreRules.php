<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Stores\Contracts\Cities\CitySummary;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Support\Geo\GeoPoint;
use Illuminate\Validation\ValidationException;

/**
 * Form rules that need the city: the name is unique in it (ignoring case) and the pin is close to its
 * centre. Call it with the city row locked, so two people can't save the same name at once.
 */
final class StoreRules
{
    public const MAX_KM_FROM_CITY_CENTRE = CitySummary::MAX_KM_FROM_CENTRE;

    public function check(City $city, StoreData $data, ?DarkStore $saved = null): void
    {
        $sameName = DarkStore::query()
            ->where('city_id', $city->id)
            ->whereRaw('lower(name) = lower(?)', [$data->name])
            ->when($saved !== null, fn ($query) => $query->whereKeyNot($saved?->id))
            ->first();

        $errors = array_filter([
            'name' => $sameName === null ? null : "{$city->name} already has a store called {$sameName->name} ({$sameName->code}).",
            'latitude' => $this->pinIsFine($city, $data, $saved) ? null : 'Pin is more than '.self::MAX_KM_FROM_CITY_CENTRE.' km from the city centre.',
        ]);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** A pin that was not moved stays valid, also when the city centre moved since. */
    private function pinIsFine(City $city, StoreData $data, ?DarkStore $saved): bool
    {
        return ($saved !== null && $saved->location->equals($data->location))
            || $data->location->kilometresTo(new GeoPoint($city->latitude, $city->longitude)) <= self::MAX_KM_FROM_CITY_CENTRE;
    }
}
