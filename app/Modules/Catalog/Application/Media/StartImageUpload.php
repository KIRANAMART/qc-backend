<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Enums\ImagePurpose;
use App\Modules\Catalog\Domain\Models\ImageUpload;
use App\Modules\Identity\Contracts\CurrentStaffMember;

/** POST /admin/v1/catalog/media/uploads: a link to send one picture straight to storage. */
final class StartImageUpload
{
    public function __construct(
        private readonly CurrentStaffMember $staff,
        private readonly ImageFiles $files,
    ) {}

    public function __invoke(string $fileName, string $contentType, ImagePurpose $usedFor): UploadLink
    {
        $upload = new ImageUpload([
            'file_name' => $fileName,
            'used_for' => $usedFor,
            'staff_id' => $this->staff->id(),
            'expires_at' => now()->addMinutes((int) config('catalog.media.link_minutes')),
        ]);
        $upload->id = $upload->newUniqueId();
        $upload->storage_key = ImageFiles::incomingKey($upload->id);
        $upload->save();

        return new UploadLink($upload->id, $this->files->uploadUrl($upload->storage_key, $upload->expires_at), $contentType, $upload->expires_at);
    }
}
