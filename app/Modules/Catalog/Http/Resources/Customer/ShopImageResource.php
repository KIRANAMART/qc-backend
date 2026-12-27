<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Customer;

use App\Modules\Catalog\Application\Media\ImageSummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A picture for customers.
 *
 * @property ImageSummary $resource
 */
final class ShopImageResource extends JsonResource
{
    public function __construct(ImageSummary $image, private readonly string $name)
    {
        parent::__construct($image);
    }

    /** Null without a picture, or before its first resize is done. */
    public static function orNull(?ImageSummary $image, string $name): ?self
    {
        return $image?->sizes === null ? null : new self($image, $name);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'alt_text' => $this->resource->altText ?? $this->name,
            /** @var array{thumb: string, card: string, full: string} Square WebP of 160, 480 and 1200 px. */
            'sizes' => $this->resource->sizes,
        ];
    }
}
