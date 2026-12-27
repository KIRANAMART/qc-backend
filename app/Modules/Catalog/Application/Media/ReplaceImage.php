<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Infrastructure\Jobs\DeleteImageFiles;
use Throwable;

/** POST /admin/v1/catalog/media/{image}/replace: another file in its place, everywhere it is used. */
final class ReplaceImage
{
    public function __construct(
        private readonly FindUpload $find,
        private readonly CheckUpload $check,
        private readonly FindImageUses $uses,
        private readonly ImageFiles $files,
        private readonly ChangeImage $change,
    ) {}

    public function __invoke(Image $image, string $uploadId, int $version): Image
    {
        // Before the file is checked, because a refused file is deleted.
        if ($image->version !== $version) {
            throw CatalogException::changedByOthers('image', $image);
        }

        $upload = ($this->find)($uploadId);
        $file = ($this->check)($upload, $this->uses->minPixels($image->id));
        $key = ImageFiles::originalKey($image->id);
        $this->files->savePrivate($key, $file->contents, $file->picture->mimeType);

        try {
            $image = $this->change->run($image, $version, 'image.replaced', function (Image $image) use ($upload, $file, $key): void {
                ($this->find)($upload->id, lock: true)->delete();
                DeleteImageFiles::dispatch([$image->original_key, $upload->storage_key])->afterCommit();
                $image->fill($file->columns($key));
                $this->change->renderAgain($image);
            });
        } catch (Throwable $e) {
            rescue(fn () => $this->files->delete($key));

            throw $e;
        }

        return $image;
    }
}
