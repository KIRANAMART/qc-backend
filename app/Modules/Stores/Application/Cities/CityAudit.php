<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Stores\Domain\Models\City;

/** Audit entries of a city. They carry the city id, so the city's own head can read them too. */
final class CityAudit
{
    public function __construct(private readonly RecordAudit $audit) {}

    /** @return array<string, mixed> the audited fields as plain values */
    public static function snapshot(City $city): array
    {
        return [
            'name' => $city->name,
            'state' => $city->state->value,
            'code' => $city->code,
            'status' => $city->status->value,
            'expected_launch_on' => $city->expected_launch_on?->toDateString(),
            'latitude' => $city->latitude,
            'longitude' => $city->longitude,
        ];
    }

    /** @param  array<string, mixed>  $before */
    public function record(string $action, City $city, array $before = []): void
    {
        $this->audit->record('stores', $action, 'city', $city->id, before: $before, after: self::snapshot($city), cityId: $city->id);
    }
}
