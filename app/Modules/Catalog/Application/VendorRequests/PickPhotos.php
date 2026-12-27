<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Application\Products\ProductErrors;
use App\Modules\Catalog\Domain\Enums\RequestPhotoKind;
use App\Modules\Catalog\Domain\Enums\SoldAs;
use App\Modules\Catalog\Domain\Models\RequestPhotoUpload;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequestPhoto;
use App\Modules\Partners\Contracts\VendorShop;

/** Turns the photos of the form into photos of the request. Files never move: sending again points to the same ones. */
final class PickPhotos
{
    private const FILE = ['file_name', 'storage_key', 'mime_type', 'width', 'height', 'size_bytes', 'checksum'];

    /** @return list<VendorProductRequestPhoto> not saved yet */
    public function __invoke(RequestData $data, VendorShop $shop, ?VendorProductRequest $previous, ProductErrors $errors): array
    {
        $uploads = RequestPhotoUpload::query()->where('vendor_id', $shop->id)->whereNotNull('checked_at')
            ->whereKey(array_filter(array_map(fn (PickedPhoto $photo): ?string => $photo->uploadId, $data->photos)))
            ->lockForUpdate()->get()->keyBy('id');
        $before = $previous === null ? collect() : $previous->photos->keyBy('id');

        $photos = [];
        foreach ($data->photos as $index => $picked) {
            $file = $picked->uploadId !== null ? $uploads->get($picked->uploadId) : $before->get((string) $picked->photoId);
            if ($file === null) {
                $errors->add("photos.{$index}", 'This photo is gone. Upload it again.');

                continue;
            }
            $photo = new VendorProductRequestPhoto([...$file->only(self::FILE), 'position' => $index + 1, 'kind' => $picked->kind]);
            $photo->id = $picked->uploadId ?? $photo->newUniqueId();
            $photos[] = $photo;
        }
        $this->checkKinds($data, $errors);

        return $photos;
    }

    private function checkKinds(RequestData $data, ProductErrors $errors): void
    {
        $kinds = array_map(fn (PickedPhoto $photo): RequestPhotoKind => $photo->kind, $data->photos);
        if (! in_array(RequestPhotoKind::Front, $kinds, true)) {
            $errors->add('photos', 'Add a photo of the front.');
        } elseif ($data->soldAs === SoldAs::Packed && ! in_array(RequestPhotoKind::Back, $kinds, true)) {
            $errors->add('photos', 'Add a photo of the back, with the label.');
        } elseif ($data->soldAs === SoldAs::Loose && in_array(RequestPhotoKind::Back, $kinds, true)) {
            $errors->add('photos', 'Loose items have no back photo.');
        }
    }
}
