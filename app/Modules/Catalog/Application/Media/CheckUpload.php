<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Models\ImageUpload;

/** Looks at what really arrived: size, type and pixels. A refused file is deleted. */
final class CheckUpload
{
    public function __construct(
        private readonly ImageFiles $files,
        private readonly EditsPictures $pictures,
    ) {}

    public function __invoke(ImageUpload $upload, int $minPixels): CheckedFile
    {
        $size = $this->files->size($upload->storage_key);
        if ($size === null || $size === 0) {
            // The row stays: the same link may still finish.
            throw MediaException::notUploaded();
        }

        try {
            // Size first, so a huge file is never read into memory.
            if ($size > PictureLimits::MAX_BYTES) {
                throw MediaException::tooLarge();
            }
            $contents = $this->files->read($upload->storage_key);
            if (strlen($contents) > PictureLimits::MAX_BYTES) {
                throw MediaException::tooLarge();
            }

            $picture = $this->pictures->inspect($contents) ?? throw MediaException::wrongType();
            if (max($picture->width, $picture->height) > PictureLimits::MAX_SIDE || $picture->width * $picture->height > PictureLimits::MAX_PIXELS) {
                throw MediaException::tooManyPixels($picture->width, $picture->height);
            }
            if (min($picture->width, $picture->height) < $minPixels) {
                throw MediaException::tooSmall($picture->width, $picture->height, $minPixels);
            }
        } catch (MediaException $refused) {
            $this->files->delete($upload->storage_key);
            $upload->delete();

            throw $refused;
        }

        return new CheckedFile($upload->file_name, $contents, $picture, hash('sha256', $contents));
    }
}
