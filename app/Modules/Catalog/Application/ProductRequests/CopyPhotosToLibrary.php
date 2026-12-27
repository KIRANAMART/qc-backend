<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Application\Media\ImageAudit;
use App\Modules\Catalog\Application\Media\ImageFiles;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Enums\ImageStatus;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\VendorProductRequestPhoto;
use App\Modules\Catalog\Infrastructure\Jobs\ResizeImage;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Vendor photos enter the media library only when a request is approved. The files are copied before the transaction,
 * so no lock waits for the storage; the vendor's own file stays, because the request still shows it.
 */
final class CopyPhotosToLibrary
{
    public function __construct(
        private readonly ImageFiles $files,
        private readonly SaveRecord $record,
        private readonly CurrentStaffMember $staff,
        private readonly ImageAudit $audit,
    ) {}

    /**
     * @param  iterable<VendorProductRequestPhoto>  $photos
     * @return list<CopiedPhoto>
     */
    public function copy(iterable $photos): array
    {
        $copies = [];
        try {
            foreach ($photos as $photo) {
                $image = new Image;
                $image->id = $image->newUniqueId();
                $image->fill([
                    'file_name' => $photo->file_name,
                    'original_key' => ImageFiles::originalKey($image->id),
                    'original_cleaned' => false,
                    'mime_type' => $photo->mime_type,
                    'width' => $photo->width,
                    'height' => $photo->height,
                    'size_bytes' => $photo->size_bytes,
                    'checksum' => $photo->checksum,
                    'crop' => null,
                    'status' => ImageStatus::Processing,
                    'revision' => 1,
                ]);
                $copies[] = new CopiedPhoto($photo, $image);
                $this->files->savePrivate($image->original_key, $this->files->read($photo->storage_key), $photo->mime_type);
            }
        } catch (Throwable $e) {
            $this->discard($copies);

            throw $e;
        }

        return $copies;
    }

    /**
     * Inside the transaction of the approval. A picture that is in the library already is used again.
     *
     * @param  list<CopiedPhoto>  $copies
     * @return array<string, string> photo id => image id
     */
    public function addToLibrary(array $copies): array
    {
        // Always in the same order, so two approvals never wait for each other.
        usort($copies, fn (CopiedPhoto $a, CopiedPhoto $b): int => $a->photo->checksum <=> $b->photo->checksum);

        $images = [];
        foreach ($copies as $copy) {
            // The same lock as an upload of this file (FinishImageUpload).
            DB::statement('select pg_advisory_xact_lock(hashtextextended(?, 0))', ['catalog.image.'.$copy->photo->checksum]);
            $image = Image::query()->where('checksum', $copy->photo->checksum)->where('status', '<>', ImageStatus::Failed)->orderBy('id')->first() ?? $this->add($copy->image);
            $copy->photo->update(['image_id' => $image->id]);
            $images[$copy->photo->id] = $image->id;
        }

        return $images;
    }

    /**
     * After the commit: files of pictures that were in the library already.
     *
     * @param  list<CopiedPhoto>  $copies
     */
    public function tidyUp(array $copies): void
    {
        $this->discard(array_values(array_filter($copies, fn (CopiedPhoto $copy): bool => ! $copy->image->exists)));
    }

    /**
     * After an error: nothing points to the copied files.
     *
     * @param  list<CopiedPhoto>  $copies
     */
    public function discard(array $copies): void
    {
        foreach ($copies as $copy) {
            rescue(fn () => $this->files->delete($copy->image->original_key));
        }
    }

    private function add(Image $image): Image
    {
        $image->created_by_id = $this->staff->id();
        $image->created_by_name = $this->staff->name();
        $this->record->save($image);
        $this->audit->record('image.created', $image, after: ImageAudit::snapshot($image));
        ResizeImage::dispatch($image->id, $image->revision)->afterCommit();

        return $image;
    }
}
