<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Application\Media\ImageFiles;
use App\Modules\Catalog\Contracts\Photos\KeepsPackPhotos;
use App\Modules\Catalog\Domain\Models\RequestPhotoUpload;

final class KeepPackPhotos implements KeepsPackPhotos
{
    public function __construct(private readonly ImageFiles $files) {}

    public function take(string $vendorId, string $uploadId): ?string
    {
        $upload = RequestPhotoUpload::query()->where('vendor_id', $vendorId)->whereNotNull('checked_at')->lockForUpdate()->find(strtolower($uploadId));
        $upload?->delete();

        return $upload?->storage_key;
    }

    public function url(string $key): string
    {
        return $this->files->privateUrl($key);
    }
}
