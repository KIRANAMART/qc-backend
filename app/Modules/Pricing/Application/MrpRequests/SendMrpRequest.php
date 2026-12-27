<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\MrpRequests;

use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Catalog\Contracts\Photos\KeepsPackPhotos;
use App\Modules\Pricing\Application\Shared\PricingException;
use App\Modules\Pricing\Application\VendorPrices\SignedInVendor;
use App\Modules\Pricing\Domain\Enums\MrpRequestStatus;
use App\Modules\Pricing\Domain\Models\MrpRequest;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** POST /vendor/v1/pricing/mrp-requests */
final class SendMrpRequest
{
    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly FindsListings $listings,
        private readonly KeepsPackPhotos $photos,
    ) {}

    public function __invoke(string $listingId, int $mrpPaise, string $uploadId): MrpRequest
    {
        $shop = $this->vendor->shop();
        $packSize = ($this->listings->ofVendor($shop->id, [$listingId])[$listingId] ?? throw new ModelNotFoundException)->packSize;
        $mrp = $packSize->mrpPaise ?? throw PricingException::noMrp();
        if ($packSize->loose) {
            throw MrpRequestException::loose();
        }
        if ($mrpPaise <= $mrp) {
            throw MrpRequestException::notHigher($mrp);
        }
        $by = $this->vendor->author();
        try {
            return DB::transaction(function () use ($shop, $packSize, $mrp, $mrpPaise, $uploadId, $by): MrpRequest {
                $photo = $this->photos->take($shop->id, $uploadId) ?? throw ValidationException::withMessages(['upload_id' => 'The photo is not there any more. Send it again.']);

                return MrpRequest::query()->create([
                    'vendor_id' => $shop->id, 'product_id' => $packSize->productId, 'pack_size_id' => $packSize->id, 'old_mrp_paise' => $mrp, 'mrp_paise' => $mrpPaise,
                    'photo_key' => $photo, 'status' => MrpRequestStatus::Waiting, 'sent_by_id' => $by->id, 'sent_by_name' => $by->name,
                ])->refresh();
            });
        } catch (UniqueConstraintViolationException) {
            // One open request per product. The rollback keeps the photo for another try.
            throw MrpRequestException::waiting();
        }
    }
}
