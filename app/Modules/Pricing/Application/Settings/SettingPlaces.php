<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Settings;

use App\Http\Api\ProblemException;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\CurrentStaffScope;
use App\Modules\Pricing\Application\Shared\PlaceAccess;
use App\Modules\Pricing\Application\Shared\StoresInScope;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Stores\Contracts\Cities\FindsCities;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * The places the signed-in staff member can look at: all cities (the default counts for everybody), their cities, and their
 * stores with the city of each. Another place is a 404, like one that does not exist.
 */
final class SettingPlaces
{
    public function __construct(
        private readonly FindsCities $cities,
        private readonly StoresInScope $stores,
        private readonly CurrentStaffScope $scope,
        private readonly CurrentStaffMember $staff,
        private readonly PlaceAccess $access,
    ) {}

    /** @return list<SettingPlace> all cities first, then each city A to Z with its stores by code */
    public function all(): array
    {
        $stores = $this->stores->all();
        $mine = [...$this->scope->cityIds() ?? [], ...array_map(fn (DarkStoreSummary $store): string => $store->cityId, array_values($stores))];
        $places = [new SettingPlace(RuleScope::All, null, null, null, null)];
        foreach ($this->cities->all() as $city) {
            if (! $this->scope->coversAllCities() && ! in_array($city->id, $mine, true)) {
                continue;
            }
            $places[] = new SettingPlace(RuleScope::City, $city->id, $city->name, $city->code, $city->id, $city->live);
            foreach ($stores as $store) {
                if ($store->cityId === $city->id) {
                    $places[] = new SettingPlace(RuleScope::Store, $store->id, $store->name, $store->code, $city->id);
                }
            }
        }

        return $places;
    }

    /** @return array<string, SettingPlace> city or store id => place */
    public function byId(): array
    {
        $places = [];
        foreach ($this->all() as $place) {
            if ($place->id !== null) {
                $places[$place->id] = $place;
            }
        }

        return $places;
    }

    public function find(RuleScope $type, ?string $id): SettingPlace
    {
        return array_find($this->all(), fn (SettingPlace $place): bool => $place->type === $type && $place->id === $id) ?? throw new ModelNotFoundException;
    }

    /** A place the staff member may change: 404 when they can't see it, 403 when they can only look. */
    public function findToChange(RuleScope $type, ?string $id): SettingPlace
    {
        $place = $this->find($type, $id);
        if (! $this->access->mayChange($type, $id)) {
            throw new ProblemException(403, 'FORBIDDEN', $type === RuleScope::All ? 'Only staff with access to all cities can change the default.' : 'You can only change settings of your own cities or stores.');
        }

        return $place;
    }

    public function mayEdit(SettingPlace $place): bool
    {
        return $this->staff->can('pricing.fees.edit') && $this->access->mayChange($place->type, $place->id);
    }
}
