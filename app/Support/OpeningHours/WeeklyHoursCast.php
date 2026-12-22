<?php

declare(strict_types=1);

namespace App\Support\OpeningHours;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * jsonb column <-> WeeklyHours.
 *
 * @implements CastsAttributes<WeeklyHours, mixed>
 */
final class WeeklyHoursCast implements CastsAttributes
{
    /** @param  array<string, mixed>  $attributes */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?WeeklyHours
    {
        return is_string($value) ? WeeklyHours::fromJson($value) : null;
    }

    /** @param  array<string, mixed>  $attributes */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! $value instanceof WeeklyHours) {
            throw new InvalidArgumentException("Set [{$key}] to WeeklyHours or null.");
        }

        return $value->toJson();
    }
}
