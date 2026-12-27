<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Vendor;

use App\Modules\Catalog\Application\Media\PictureLimits;
use App\Modules\Catalog\Application\Products\ProductContext;
use App\Modules\Catalog\Domain\Enums\ImagePurpose;
use App\Modules\Catalog\Domain\Enums\PackUnit;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\AttributeValue;
use App\Modules\Catalog\Http\Requests\Vendor\ProductRequests\ProductRequestRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What the request form offers.
 *
 * @property ProductContext $resource
 */
final class RequestOptionsResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $shelfLife = $this->attribute('shelf_life');

        return [
            // Send the code.
            'food_types' => $this->choices('food_type'),
            'storages' => $this->choices('storage'),
            'countries' => $this->choices('country_of_origin'),
            /** @var array{min: int, max: int} */
            'shelf_life_days' => ['min' => $shelfLife->min_value ?? 1, 'max' => $shelfLife->max_value ?? 1825],
            /** @var list<'g'|'kg'|'ml'|'l'|'piece'|'pack'> */
            'units' => array_column(PackUnit::cases(), 'value'),
            /** @var array{sizes: int, photos: int, photo_min_pixels: int, photo_max_bytes: int, photo_types: list<string>, waiting_requests: int} */
            'limits' => [
                'sizes' => ProductRequestRequest::MAX_SIZES,
                'photos' => ProductRequestRequest::MAX_PHOTOS,
                'photo_min_pixels' => ImagePurpose::Product->minPixels(),
                'photo_max_bytes' => PictureLimits::MAX_BYTES,
                'photo_types' => PictureLimits::TYPES,
                'waiting_requests' => (int) config('catalog.vendors.max_waiting_requests'),
            ],
        ];
    }

    /** @return list<array{code: string, label: string}> */
    private function choices(string $code): array
    {
        return array_values(array_map(fn (AttributeValue $value): array => ['code' => (string) $value->code, 'label' => $value->label], $this->attribute($code)?->values->all() ?? []));
    }

    private function attribute(string $code): ?Attribute
    {
        return $this->resource->attributes->first(fn (Attribute $attribute): bool => $attribute->built_in && $attribute->code === $code);
    }
}
