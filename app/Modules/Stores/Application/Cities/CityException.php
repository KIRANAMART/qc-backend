<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

use App\Http\Api\ProblemException;

/** Business rule errors of cities (problem+json codes, doc 07). */
final class CityException extends ProblemException
{
    public static function notReady(string $city): self
    {
        return new self(409, 'CITY_NOT_READY', "No store in {$city} is ready. A city goes live once one store is open and has a service area and timings.");
    }

    public static function codeLocked(): self
    {
        return new self(409, 'CITY_CODE_LOCKED', 'The code can no longer change, stores of this city use it.');
    }

    public static function changedByOthers(): self
    {
        return new self(409, 'CITY_VERSION_CONFLICT', 'This city was updated by someone else. Reload it and try again.');
    }
}
