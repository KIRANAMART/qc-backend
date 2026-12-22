<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Documents;

use App\Modules\Partners\Application\Registration\EditableApplication;
use App\Modules\Partners\Domain\Enums\ChangeItem;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Domain\Models\VendorApplicationDocument;
use App\Modules\Partners\Domain\Models\VendorApplicationUpload;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * POST /vendor/v1/partners/application/uploads/{upload}/complete: checks size and real type, then the file
 * takes the place of the old one. The checked bytes are saved under a new key, so whoever still has the
 * upload link can't swap the file after the check.
 */
final class FinishDocumentUpload
{
    public function __construct(
        private readonly EditableApplication $editable,
        private readonly DocumentFiles $files,
        private readonly DocumentInspector $inspector,
    ) {}

    public function __invoke(VendorApplication $application, string $uploadId): VendorApplicationDocument
    {
        /** @var VendorApplicationUpload $upload */
        $upload = VendorApplicationUpload::query()->where('application_id', $application->id)->findOrFail($uploadId);
        $this->editable->checkDocument($application, $upload->type);

        $size = $this->files->size($upload->storage_key);
        if ($size === null || $size === 0) {
            // The row stays: the same link may still finish.
            throw DocumentException::notUploaded();
        }

        try {
            // Size first, so a huge file is never read into memory.
            if ($size > DocumentInspector::MAX_BYTES) {
                throw DocumentException::tooLarge($size);
            }
            $contents = $this->files->read($upload->storage_key);
            if (strlen($contents) > DocumentInspector::MAX_BYTES) {
                throw DocumentException::tooLarge(strlen($contents));
            }
            $mimeType = $this->inspector->type($contents);
        } catch (DocumentException $refused) {
            $this->files->delete($upload->storage_key);
            $upload->delete();

            throw $refused;
        }

        $key = DocumentFiles::checkedKey($application->id, DocumentInspector::TYPES[$mimeType]);
        $this->files->save($key, $contents, $mimeType);

        try {
            $document = DB::transaction(fn (): VendorApplicationDocument => $this->replace($application, $upload, $key, $mimeType, strlen($contents)));
        } catch (Throwable $e) {
            $this->files->delete($key);

            throw $e;
        }

        return $document;
    }

    private function replace(VendorApplication $application, VendorApplicationUpload $upload, string $key, string $mimeType, int $size): VendorApplicationDocument
    {
        $locked = $this->editable->lock($application);
        // Again behind the lock: another tab may have sent the application or finished this upload.
        VendorApplicationUpload::query()->lockForUpdate()->findOrFail($upload->id);
        $this->editable->checkDocument($locked, $upload->type);

        $unused = [$upload->storage_key];
        $old = $locked->currentDocument($upload->type);
        if ($old !== null && $locked->submit_count === 0) {
            // Nobody but the vendor saw it: no reason to keep it.
            $unused[] = $old->storage_key;
            $old->delete();
        } elseif ($old !== null) {
            $old->forceFill(['replaced_at' => now()])->save();
        }

        $document = VendorApplicationDocument::query()->create([
            'application_id' => $locked->id,
            'type' => $upload->type,
            'file_name' => $upload->file_name,
            'mime_type' => $mimeType,
            'size_bytes' => $size,
            'storage_key' => $key,
            'uploaded_at' => now(),
        ]);
        $locked->markFixed(ChangeItem::forDocument($upload->type));
        $locked->updated_at = now();
        $locked->save();
        $upload->delete();

        DB::afterCommit(function () use ($unused): void {
            foreach ($unused as $key) {
                // The new file is in place. An old one that stays behind must not turn this into an error.
                rescue(fn () => $this->files->delete($key));
            }
        });

        return $document;
    }
}
