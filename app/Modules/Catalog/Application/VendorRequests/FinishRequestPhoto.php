<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Application\Media\CheckPicture;
use App\Modules\Catalog\Application\Media\ImageFiles;
use App\Modules\Catalog\Application\Media\MediaException;
use App\Modules\Catalog\Domain\Enums\ImagePurpose;
use App\Modules\Catalog\Domain\Models\RequestPhotoUpload;
use App\Modules\Partners\Contracts\VendorShop;
use Throwable;

/**
 * POST /vendor/v1/catalog/product-requests/uploads/{upload}/complete. The checked bytes are saved under a new key, so
 * whoever still has the upload link can't swap them. A repeat answers with the photo that is saved.
 */
final class FinishRequestPhoto
{
    public function __construct(
        private readonly CheckPicture $check,
        private readonly ImageFiles $files,
    ) {}

    public function __invoke(VendorShop $shop, string $uploadId): RequestPhotoUpload
    {
        $upload = $this->find($shop, $uploadId);
        $incoming = $upload->incoming_key;
        if ($incoming === null) {
            return $upload;
        }

        try {
            $file = ($this->check)($incoming, $upload->file_name, ImagePurpose::Product->minPixels());
        } catch (MediaException $problem) {
            // Two calls at once: the other one was faster and cleaned up.
            $saved = $this->find($shop, $uploadId);
            if ($saved->checked_at !== null) {
                return $saved;
            }
            if ($problem->getStatusCode() === 400) {
                $this->files->delete($incoming);
                $upload->delete();
            }

            throw $problem;
        }

        $key = ImageFiles::requestPhotoKey($shop->id, $upload->newUniqueId());
        $this->files->savePrivate($key, $file->contents, $file->picture->mimeType);
        try {
            $first = RequestPhotoUpload::query()->whereKey($upload->id)->whereNull('checked_at')->update([
                'incoming_key' => null,
                'checked_at' => now(),
                'storage_key' => $key,
                'mime_type' => $file->picture->mimeType,
                'width' => $file->picture->width,
                'height' => $file->picture->height,
                'size_bytes' => strlen($file->contents),
                'checksum' => $file->checksum,
            ]) === 1;
        } catch (Throwable $e) {
            rescue(fn () => $this->files->delete($key));

            throw $e;
        }
        rescue(fn () => $this->files->delete($first ? $incoming : $key));

        return $this->find($shop, $uploadId);
    }

    /** 404 for an upload of another vendor, and for one that was sent with a request already. */
    private function find(VendorShop $shop, string $id): RequestPhotoUpload
    {
        return RequestPhotoUpload::query()->where('vendor_id', $shop->id)->findOrFail(strtolower($id));
    }
}
