<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\ProductRequests\ProductRequestView;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequestPhoto;
use App\Modules\Catalog\Domain\Models\VendorProductRequestSize;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A product request as staff review it. The answers of the vendor stay as sent, also after staff corrected them.
 *
 * @property ProductRequestView $resource
 */
final class ProductRequestResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $sent = $this->resource->request;
        $shop = $this->resource->shop;

        return [
            'id' => $sent->id,
            /** @var string NP-000214. Works in the address too. */
            'number' => $sent->displayNumber(),
            'status' => $sent->status,
            'sent_at' => $sent->sent_at->toIso8601String(),
            'sent_by' => $sent->sent_by_name,
            'vendor_note' => $sent->vendor_note,
            /** @var array{id: string, number: string, name: string, city: string|null, active: bool, requests: int, approved: int} requests and approved: how many it sent, and how many were approved. */
            'vendor' => [
                'id' => $shop->id,
                'number' => $shop->number,
                'name' => $shop->name,
                'city' => $shop->cityName,
                'active' => $shop->active,
                'requests' => $this->resource->sentByShop,
                'approved' => $this->resource->approvedOfShop,
            ],
            'name' => $sent->name,
            /** @var string|null As the vendor wrote it. */
            'brand_name' => $sent->brand_name,
            /** @var bool The vendor picked "No brand". */
            'unbranded' => $sent->unbranded,
            /** @var array{id: string, name: string, status: 'active'|'hidden'}|null The brand in our list. Null with a brand_name = new to us: add the brand first. */
            'brand' => $this->resource->brand === null ? null : [
                'id' => $this->resource->brand->id,
                'name' => $this->resource->brand->name,
                'status' => $this->resource->brand->status->value,
            ],
            /** @var array{id: string, path: list<string>, food: bool, medicine: bool} path: names from the main category down. */
            'category' => [
                'id' => $sent->category_id,
                'path' => $this->resource->path,
                'food' => $this->resource->food,
                'medicine' => $this->resource->medicine,
            ],
            'sold_as' => $sent->sold_as,
            /** @var list<array{attribute_id: string, code: string, name: string, value: string|int, display: string}> As the product form sends them. */
            'attributes' => $this->resource->answers,
            /** @var array{maker: string|null, care: string|null, fssai: string|null, ingredients: string|null} */
            'label' => [
                'maker' => $sent->label_maker,
                'care' => $sent->label_care,
                'fssai' => $sent->label_fssai,
                'ingredients' => $sent->label_ingredients,
            ],
            /** @var list<array{id: string, label: string, size: float, unit: 'g'|'kg'|'ml'|'l'|'piece'|'pack', mrp_paise: int, barcode: string|null, pack_size_id: string|null, added: bool}> pack_size_id: what it became; null = not decided or left out. added: it is new on the product. */
            'sizes' => $sent->sizes->map(fn (VendorProductRequestSize $size): array => [
                'id' => $size->id,
                'label' => $size->label(),
                'size' => $size->size,
                'unit' => $size->unit->value,
                'mrp_paise' => $size->mrp_paise,
                'barcode' => $size->barcode,
                'pack_size_id' => $size->variant_id,
                'added' => $size->added,
            ])->values()->all(),
            /** @var list<array{id: string, kind: 'front'|'back'|'other', file_name: string, width: int, height: int, url: string, image_id: string|null}> The first one is the main photo. url: ends after a few minutes. image_id: its copy in the media library. */
            'photos' => $sent->photos->map(fn (VendorProductRequestPhoto $photo): array => [
                'id' => $photo->id,
                'kind' => $photo->kind->value,
                'file_name' => $photo->file_name,
                'width' => $photo->width,
                'height' => $photo->height,
                'url' => $this->resource->photoUrls[$photo->id],
                'image_id' => $photo->image_id,
            ])->values()->all(),
            // Is it in the catalog already?
            'match' => $sent->match,
            /** @var list<ProductMatchResource> Up to 3 products that may be the same, best first. Empty after the decision. */
            'matches' => ProductMatchResource::collection($this->resource->matches),
            /** @var array{id: string, number: string, status: string, reject_reason: string|null, message: string|null}|null The request the vendor sent before. */
            'previous' => $this->other($sent->previous),
            /** @var array{id: string, number: string, status: string, reject_reason: string|null, message: string|null}|null The vendor sent it again. */
            'next' => $this->other($sent->next),
            'decision' => $sent->decision,
            /** @var array{id: string, number: string, name: string}|null What it became. */
            'product' => $sent->product === null ? null : ['id' => $sent->product->id, 'number' => $sent->product->displayNumber(), 'name' => $sent->product->name],
            /** @var int Pack sizes per location that the vendor got from it. */
            'listings' => $this->resource->listings,
            'reject_reason' => $sent->reject_reason,
            /** @var string|null What staff wrote to the vendor. */
            'message' => $sent->message,
            'decided_by' => $sent->decided_by_name,
            'decided_at' => $sent->decided_at?->toIso8601String(),
            // The vendor took it back.
            'withdrawn_at' => $sent->withdrawn_at?->toIso8601String(),
            'withdrawn_by' => $sent->withdrawn_by_name,
        ];
    }

    /** @return array{id: string, number: string, status: string, reject_reason: string|null, message: string|null}|null */
    private function other(?VendorProductRequest $other): ?array
    {
        return $other === null ? null : [
            'id' => $other->id,
            'number' => $other->displayNumber(),
            'status' => $other->status->value,
            'reject_reason' => $other->reject_reason?->value,
            'message' => $other->message,
        ];
    }
}
