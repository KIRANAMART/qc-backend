<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

/** Looks at what really arrived in a file: size, type and pixels. */
final class CheckPicture
{
    public function __construct(
        private readonly ImageFiles $files,
        private readonly EditsPictures $pictures,
    ) {}

    /** @throws MediaException 409 while nothing arrived, 400 for a file we can't use */
    public function __invoke(string $key, string $fileName, int $minPixels): CheckedFile
    {
        $size = $this->files->size($key);
        if ($size === null || $size === 0) {
            throw MediaException::notUploaded();
        }
        // Size first, so a huge file is never read into memory.
        if ($size > PictureLimits::MAX_BYTES) {
            throw MediaException::tooLarge();
        }
        $contents = $this->files->read($key);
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

        return new CheckedFile($fileName, $contents, $picture, hash('sha256', $contents));
    }
}
