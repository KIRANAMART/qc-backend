<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\ServiceAreas;

use App\Http\Api\ProblemException;

/** Business rule errors of service areas (problem+json codes, doc 07). */
final class ServiceAreaException extends ProblemException
{
    public static function changedByOthers(): self
    {
        return new self(409, 'SERVICE_AREA_VERSION_CONFLICT', 'This area was updated by someone else. Reload it and try again.');
    }

    /** @param  non-empty-list<AreaOverlap>  $overlaps biggest first */
    public static function overlaps(array $overlaps): self
    {
        $names = implode(', ', array_map(fn (AreaOverlap $overlap): string => "{$overlap->name} ({$overlap->code})", $overlaps));

        return new self(409, 'SERVICE_AREA_OVERLAP', "Overlaps {$names}. Make the area smaller, or cut off the overlap.", extensions: [
            'overlaps' => array_map(fn (AreaOverlap $overlap): array => [
                'store_id' => $overlap->storeId,
                'code' => $overlap->code,
                'name' => $overlap->name,
                'area_km2' => $overlap->areaKm2,
            ], $overlaps),
        ]);
    }
}
