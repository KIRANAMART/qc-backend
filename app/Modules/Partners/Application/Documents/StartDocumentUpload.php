<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Documents;

use App\Modules\Partners\Application\Registration\EditableApplication;
use App\Modules\Partners\Domain\Enums\DocumentType;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Domain\Models\VendorApplicationUpload;

/** POST /vendor/v1/partners/application/uploads: a link to send one file straight to the private bucket. */
final class StartDocumentUpload
{
    public function __construct(
        private readonly EditableApplication $editable,
        private readonly DocumentFiles $files,
    ) {}

    public function __invoke(VendorApplication $application, DocumentType $type, string $fileName, string $contentType): UploadLink
    {
        $this->editable->checkDocument($application, $type);

        $upload = new VendorApplicationUpload([
            'application_id' => $application->id,
            'type' => $type,
            'file_name' => $fileName,
            'expires_at' => now()->addMinutes((int) config('partners.documents.link_minutes')),
        ]);
        $upload->id = $upload->newUniqueId();
        $upload->storage_key = DocumentFiles::incomingKey($application->id, $upload->id);
        $upload->save();

        return new UploadLink($upload, $this->files->uploadUrl($upload->storage_key, $upload->expires_at), $contentType);
    }
}
