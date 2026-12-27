<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Application\Listings\ListingAudit;
use App\Modules\Catalog\Application\Listings\VendorTransaction;
use App\Modules\Catalog\Application\ProductRequests\FindCatalogMatches;
use App\Modules\Catalog\Application\Products\LoadProductContext;
use App\Modules\Catalog\Application\Products\ProductErrors;
use App\Modules\Catalog\Domain\Enums\ProductRequestStatus;
use App\Modules\Catalog\Domain\Models\RequestPhotoUpload;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequestPhoto;
use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Support\Facades\DB;

/** A vendor asks for a product we don't have, or sends a request again after a change. It goes to the queue of our staff. */
final class SendRequest
{
    public function __construct(
        private readonly VendorTransaction $vendor,
        private readonly LoadProductContext $context,
        private readonly RequestRules $rules,
        private readonly PickPhotos $photos,
        private readonly FindCatalogMatches $matches,
        private readonly CurrentVendorUser $user,
        private readonly ListingAudit $audit,
    ) {}

    /** @param  VendorProductRequest|null  $previous  the one that is sent again */
    public function __invoke(VendorShop $shop, RequestData $data, ?VendorProductRequest $previous = null): SentRequest
    {
        return DB::transaction(function () use ($shop, $data, $previous): SentRequest {
            // First the request, then the vendor: the same order as an approval.
            $previous = $previous === null ? null : VendorProductRequest::query()->lockForUpdate()->findOrFail($previous->id);
            $this->vendor->lock($shop->id);

            $sent = $this->sentBefore($shop, $data);
            if ($sent !== null && $sent->previous_request_id === $previous?->id) {
                return new SentRequest($sent, false);
            }
            $this->checkMaySend($shop, $previous);

            $errors = new ProductErrors;
            $this->rules->check($data, $shop, ($this->context)(), $errors);
            $photos = ($this->photos)($data, $shop, $previous, $errors);
            $errors->throwIfAny();

            return new SentRequest($this->save($shop, $data, $photos, $previous), true);
        });
    }

    /** A photo keeps the id of its upload, so a form that comes twice is recognised by its photos. */
    private function sentBefore(VendorShop $shop, RequestData $data): ?VendorProductRequest
    {
        $uploads = array_filter(array_map(fn (PickedPhoto $photo): ?string => $photo->uploadId, $data->photos));

        return $uploads === [] ? null : VendorProductRequest::query()->where('vendor_id', $shop->id)
            ->whereIn('id', VendorProductRequestPhoto::query()->select('request_id')->whereKey($uploads))->first();
    }

    private function checkMaySend(VendorShop $shop, ?VendorProductRequest $previous): void
    {
        if ($previous !== null) {
            if ($previous->next !== null) {
                throw VendorRequestException::alreadySentAgain($previous->next);
            }
            if (! $previous->canSendAgain()) {
                throw VendorRequestException::cantSendAgain($previous);
            }
        }

        $max = (int) config('catalog.vendors.max_waiting_requests');
        if (VendorProductRequest::query()->where('vendor_id', $shop->id)->where('status', ProductRequestStatus::Waiting)->count() >= $max) {
            throw VendorRequestException::tooMany($max);
        }
    }

    /** @param  list<VendorProductRequestPhoto>  $photos */
    private function save(VendorShop $shop, RequestData $data, array $photos, ?VendorProductRequest $previous): VendorProductRequest
    {
        $request = VendorProductRequest::query()->create([
            'vendor_id' => $shop->id,
            'location_ids' => $data->locationIds,
            'sent_by_id' => $this->user->id(),
            'sent_by_name' => $this->user->name(),
            'sent_at' => now(),
            'vendor_note' => $data->note,
            'previous_request_id' => $previous?->id,
            'name' => $data->name,
            'brand_name' => $data->brandName,
            'unbranded' => $data->brandName === null,
            'category_id' => $data->categoryId,
            'sold_as' => $data->soldAs,
            ...$data->answers,
            ...$data->label,
        ])->refresh();
        foreach ($data->sizes as $index => $size) {
            $request->sizes()->create(['position' => $index + 1, 'size' => $size->size, 'unit' => $size->unit, 'mrp_paise' => $size->mrpPaise, 'barcode' => $size->barcode]);
        }
        $request->photos()->saveMany($photos);
        RequestPhotoUpload::query()->whereKey(array_map(fn (VendorProductRequestPhoto $photo): string => $photo->id, $photos))->delete();

        $request->load(['sizes', 'photos']);
        $this->matches->refresh($request);
        $this->audit->record('product_request.sent', 'product_request', $request->id, $shop, after: array_filter([
            'number' => $request->displayNumber(), 'name' => $request->name, 'sent_again_after' => $previous?->displayNumber(),
        ]));

        return $request;
    }
}
