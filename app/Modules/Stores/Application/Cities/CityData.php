<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

use App\Modules\Stores\Domain\Enums\IndianState;

/** The checked fields of the shared create / edit form (STR-W1), without the status. */
final readonly class CityData
{
    public function __construct(
        public string $name,
        public IndianState $state,
        public string $code,
        public ?string $expectedLaunchOn,
        public float $latitude,
        public float $longitude,
    ) {}

    /** @return array{name: string, state: IndianState, code: string, expected_launch_on: string|null, latitude: float, longitude: float} */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'state' => $this->state,
            'code' => $this->code,
            'expected_launch_on' => $this->expectedLaunchOn,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }
}
