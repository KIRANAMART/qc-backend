<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Vendor;

use App\Modules\Catalog\Application\VendorRequests\VendorRequestView;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequestPhoto;
use App\Modules\Catalog\Domain\Models\VendorProductRequestSize;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A request as its vendor sees it: what was sent, and our answer. It never names our staff.
 *
 * @property VendorRequestView $resource
 */
final class OwnProductRequestResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $sent = $this->resource->request;

        return [
            'id' => $sent->id,
            /** @var string NP-000214. Works in the address too. */
            'number' => $sent->displayNumber(),
            'status' => $sent->status,
            'sent_at' => $sent->sent_at->toIso8601String(),
            'sent_by' => $sent->sent_by_name,
            'name' => $sent->name,
            'brand_name' => $sent->brand_name,
            'unbranded' => $sent->unbranded,
            /** @var array{id: string, path: list<string>, food: bool, medicine: bool} path: names from the main category down. */
            'category' => [
                'id' => $sent->category_id,
                'path' => $this->resource->path,
                'food' => $this->resource->food,
                'medicine' => $this->resource->medicine,
            ],
            'sold_as' => $sent->sold_as,
            // The next four as the form sends them; "attributes" has them as people read them.
            'food_type' => $sent->food_type,
            'storage' => $sent->storage,
            'shelf_life' => $sent->shelf_life,
            'country_of_origin' => $sent->country_of_origin,
            /** @var list<array{name: string, display: string}> */
            'attributes' => array_map(fn (array $answer): array => ['name' => $answer['name'], 'display' => $answer['display']], $this->resource->answers),
            /** @var array{maker: string|null, care: string|null, fssai: string|null, ingredients: string|null} */
            'label' => [
                'maker' => $sent->label_maker,
                'care' => $sent->label_care,
                'fssai' => $sent->label_fssai,
                'ingredients' => $sent->label_ingredients,
            ],
            /** @var list<array{id: string, label: string, size: float, unit: 'g'|'kg'|'ml'|'l'|'piece'|'pack', mrp_paise: int, barcode: string|null, became: array{pack_size_id: string, label: string, new: bool}|null}> became: the pack size in our catalog; new = it was added for you. Null = not decided, or not added. */
            'sizes' => $sent->sizes->map(fn (VendorProductRequestSize $size): array => [
                'id' => $size->id,
                'label' => $size->label(),
                'size' => $size->size,
                'unit' => $size->unit->value,
                'mrp_paise' => $size->mrp_paise,
                'barcode' => $size->barcode,
                'became' => $this->became($sent, $size),
            ])->values()->all(),
            /** @var list<array{id: string, kind: 'front'|'back'|'other', file_name: string, width: int, height: int, url: string}> The first one is the main photo. id: send it as photo_id to use it again. url: ends after a few minutes. */
            'photos' => $sent->photos->map(fn (VendorProductRequestPhoto $photo): array => [
                'id' => $photo->id,
                'kind' => $photo->kind->value,
                'file_name' => $photo->file_name,
                'width' => $photo->width,
                'height' => $photo->height,
                'url' => $this->resource->photoUrls[$photo->id],
            ])->values()->all(),
            // Where you wanted to sell it.
            'location_ids' => $sent->location_ids,
            'vendor_note' => $sent->vendor_note,
            'decided_at' => $sent->decided_at?->toIso8601String(),
            // new_product, or added_to_existing: we had it already.
            'decision' => $sent->decision,
            /** @var array{id: string, number: string, name: string}|null What it is called in our catalog. */
            'product' => $sent->product === null ? null : ['id' => $sent->product->id, 'number' => $sent->product->displayNumber(), 'name' => $sent->product->name],
            /** @var list<ListingResource> In your products now. */
            'listings' => ListingResource::collection($this->resource->listings),
            'reject_reason' => $sent->reject_reason,
            /** @var string|null What we wrote to you. */
            'message' => $sent->message,
            'withdrawn_at' => $sent->withdrawn_at?->toIso8601String(),
            'withdrawn_by' => $sent->withdrawn_by_name,
            /** @var bool Taken back, or rejected for a reason you can fix, and not sent again yet. */
            'can_send_again' => $sent->next === null && $sent->canSendAgain(),
            /** @var array{id: string, number: string}|null The request this one repeats. */
            'previous' => self::other($sent->previous),
            /** @var array{id: string, number: string}|null Sent again as. */
            'next' => self::other($sent->next),
        ];
    }

    /** @return array{pack_size_id: string, label: string, new: bool}|null */
    private function became(VendorProductRequest $sent, VendorProductRequestSize $size): ?array
    {
        $packSize = $sent->product?->variants->first(fn (ProductVariant $variant): bool => $variant->id === $size->variant_id);

        return $packSize === null ? null : ['pack_size_id' => $packSize->id, 'label' => $packSize->label(), 'new' => $size->added];
    }

    /** @return array{id: string, number: string}|null */
    private static function other(?VendorProductRequest $other): ?array
    {
        return $other === null ? null : ['id' => $other->id, 'number' => $other->displayNumber()];
    }
}
