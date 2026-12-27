<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Vendor;

use App\Modules\Catalog\Application\Media\ImageSummary;
use App\Modules\Catalog\Application\VendorCatalog\CatalogProductDetails;
use App\Modules\Catalog\Http\Resources\ImageSummaryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A product of our catalog with its label, to compare with the pack in hand.
 *
 * @property CatalogProductDetails $resource
 */
final class CatalogProductDetailsResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $product = $this->resource->view->product;

        return [
            /** @var CatalogProductResource The same as in the list. */
            'product' => new CatalogProductResource($this->resource->listed),
            'description' => $product->description,
            /** @var list<array{name: string, display: string}> "Storage", "Chilled". */
            'attributes' => array_map(fn (array $answer): array => ['name' => $answer['name'], 'display' => $answer['display']], $this->resource->view->answers()),
            /** @var array{maker: string|null, care: string|null, importer: string|null, fssai: string|null, ingredients: string|null, nutrition: string|null} As printed on the pack. */
            'label' => [
                'maker' => $product->label_maker,
                'care' => $product->label_care,
                'importer' => $product->label_importer,
                'fssai' => $product->label_fssai,
                'ingredients' => $product->label_ingredients,
                'nutrition' => $product->label_nutrition,
            ],
            /** @var list<ImageSummaryResource> The first one is the main image. */
            'images' => array_map(fn (ImageSummary $image): ImageSummaryResource => new ImageSummaryResource($image), array_values($this->resource->view->images)),
        ];
    }
}
