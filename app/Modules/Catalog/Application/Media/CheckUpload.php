<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Models\ImageUpload;

/** Checks an upload of our staff. A refused file is deleted. */
final class CheckUpload
{
    public function __construct(
        private readonly CheckPicture $check,
        private readonly ImageFiles $files,
    ) {}

    public function __invoke(ImageUpload $upload, int $minPixels): CheckedFile
    {
        try {
            return ($this->check)($upload->storage_key, $upload->file_name, $minPixels);
        } catch (MediaException $problem) {
            // While nothing arrived the row stays: the same link may still finish.
            if ($problem->getStatusCode() === 400) {
                $this->files->delete($upload->storage_key);
                $upload->delete();
            }

            throw $problem;
        }
    }
}
