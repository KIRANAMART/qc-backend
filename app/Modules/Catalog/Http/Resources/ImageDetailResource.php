<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\Media\ImageUse;
use App\Modules\Catalog\Application\Media\ImageView;
use Illuminate\Http\Request;

/** One opened image: also where it is used, and the original for the crop tool. */
final class ImageDetailResource extends ImageResource
{
    /** @param  list<ImageUse>  $usedBy */
    public function __construct(
        ImageView $view,
        private readonly array $usedBy,
        private readonly string $originalUrl,
    ) {
        parent::__construct($view);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            /** @var list<array{type: 'product'|'category'|'brand', id: string, name: string, number: string|null, position: int|null, pack_size: string|null}> position 1 = main image of the product. */
            'used_by' => array_map(fn (ImageUse $use): array => $use->toArray(), $this->usedBy),
            /** @var string The original for the crop tool. The link ends after 5 minutes. */
            'original_url' => $this->originalUrl,
        ];
    }
}
