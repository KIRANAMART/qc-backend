<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Requests\Admin\ServiceAreas;

use App\Modules\Stores\Domain\Enums\ServiceAreaMode;
use App\Modules\Stores\Domain\GeoPoint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The service area editor (STR-W3). What needs the map (crossing lines, overlap) is in ServiceAreaRules. */
final class SaveServiceAreaRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // radius: a circle around the store. shape: drawn by hand.
            'mode' => ['required', Rule::enum(ServiceAreaMode::class)],
            // Required for mode radius. 0.5 to 10 km in steps of 0.1.
            'radius_km' => ['nullable', 'required_if:mode,radius', 'numeric', 'between:0.5,10', 'decimal:0,1'],
            // Required for mode shape. The corners in order; no need to repeat the first one at the end.
            'points' => ['nullable', 'required_if:mode,shape', 'array', 'list', 'min:3', 'max:100'],
            'points.*.latitude' => ['required', 'numeric', 'between:6,38'],
            'points.*.longitude' => ['required', 'numeric', 'between:68,98'],
            // The version you loaded, null for the first area. 409 SERVICE_AREA_VERSION_CONFLICT when it changed since.
            'version' => ['present', 'nullable', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'mode.*' => 'Pick Radius or Draw shape.',
            'radius_km.*' => 'Enter 0.5 to 10 km, in steps of 0.1.',
            'points.max' => 'Use at most 100 points.',
            'points.*.latitude.*' => 'Every point needs a latitude inside India (6 to 38).',
            'points.*.longitude.*' => 'Every point needs a longitude inside India (68 to 98).',
            'points.*' => 'Draw at least 3 points.',
        ];
    }

    public function radiusKm(): ?float
    {
        return $this->validated('mode') === ServiceAreaMode::Radius->value ? (float) $this->validated('radius_km') : null;
    }

    /** @return list<GeoPoint> */
    public function points(): array
    {
        /** @var list<array{latitude: float|int|string, longitude: float|int|string}> $points */
        $points = $this->validated('points') ?? [];

        return array_map(fn (array $point): GeoPoint => new GeoPoint((float) $point['latitude'], (float) $point['longitude']), $points);
    }

    public function version(): ?int
    {
        $version = $this->validated('version');

        return $version === null ? null : (int) $version;
    }
}
