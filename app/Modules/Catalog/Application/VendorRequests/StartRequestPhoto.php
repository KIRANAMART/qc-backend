<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Application\Media\ImageFiles;
use App\Modules\Catalog\Application\Media\UploadLink;
use App\Modules\Catalog\Domain\Models\RequestPhotoUpload;
use App\Modules\Partners\Contracts\VendorShop;

/** POST /vendor/v1/catalog/product-requests/uploads: a link to send one photo straight to storage. */
final class StartRequestPhoto
{
    public function __construct(private readonly ImageFiles $files) {}

    public function __invoke(VendorShop $shop, string $fileName, string $contentType): UploadLink
    {
        $upload = new RequestPhotoUpload([
            'vendor_id' => $shop->id,
            'file_name' => $fileName,
            'expires_at' => now()->addMinutes((int) config('catalog.media.link_minutes')),
        ]);
        $upload->id = $upload->newUniqueId();
        $key = ImageFiles::incomingKey($upload->id);
        $upload->incoming_key = $key;
        $upload->save();

        return new UploadLink($upload->id, $this->files->uploadUrl($key, $upload->expires_at), $contentType, $upload->expires_at);
    }
}
