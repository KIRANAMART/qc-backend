<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Enums\ImageStatus;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\ImageUpload;
use App\Modules\Catalog\Infrastructure\Jobs\ResizeImage;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * POST /admin/v1/catalog/media/uploads/{upload}/complete: checks the file, puts it in the library and starts the
 * resize job. The checked bytes are saved under a new key, so whoever still has the upload link can't swap them.
 */
final class FinishImageUpload
{
    public function __construct(
        private readonly FindUpload $find,
        private readonly CheckUpload $check,
        private readonly ImageFiles $files,
        private readonly SaveRecord $record,
        private readonly CurrentStaffMember $staff,
        private readonly ImageAudit $audit,
    ) {}

    public function __invoke(string $uploadId): FinishedUpload
    {
        $upload = ($this->find)($uploadId);
        $file = ($this->check)($upload, $upload->used_for->minPixels());

        $image = new Image;
        $image->id = $image->newUniqueId();
        $image->fill($file->columns(ImageFiles::originalKey($image->id)));

        $same = $this->sameFile($file);
        if ($same === null) {
            $this->files->savePrivate($image->original_key, $file->contents, $file->picture->mimeType);
        }

        try {
            $finished = DB::transaction(fn (): FinishedUpload => $this->add($upload, $image, $file, $same !== null));
        } catch (Throwable $e) {
            rescue(fn () => $this->files->delete($image->original_key));

            throw $e;
        }

        rescue(fn () => $this->files->delete($upload->storage_key));
        if ($finished->alreadyInLibrary && $same === null) {
            rescue(fn () => $this->files->delete($image->original_key));
        }

        return $finished;
    }

    private function add(ImageUpload $upload, Image $image, CheckedFile $file, bool $seen): FinishedUpload
    {
        // Two uploads of the same file at the same moment: the second one finds the first.
        DB::statement('select pg_advisory_xact_lock(hashtextextended(?, 0))', ['catalog.image.'.$file->checksum]);
        ($this->find)($upload->id, lock: true)->delete();

        $same = $this->sameFile($file);
        if ($same !== null) {
            return new FinishedUpload($same, true);
        }
        if ($seen) {
            // It was deleted from the library in the last moment.
            $this->files->savePrivate($image->original_key, $file->contents, $file->picture->mimeType);
        }

        $image->status = ImageStatus::Processing;
        $image->revision = 1;
        $image->created_by_id = $this->staff->id();
        $image->created_by_name = $this->staff->name();
        $this->record->save($image);
        $this->audit->record('image.created', $image, after: ImageAudit::snapshot($image));
        ResizeImage::dispatch($image->id, $image->revision)->afterCommit();

        return new FinishedUpload($image, false);
    }

    private function sameFile(CheckedFile $file): ?Image
    {
        return Image::query()->where('checksum', $file->checksum)->where('status', '<>', ImageStatus::Failed)->orderBy('id')->first();
    }
}
