<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Jobs;

use App\Modules\Catalog\Application\Media\EditsPictures;
use App\Modules\Catalog\Application\Media\FinishRendering;
use App\Modules\Catalog\Application\Media\ImageFiles;
use App\Modules\Catalog\Application\Media\UnreadablePicture;
use App\Modules\Catalog\Domain\Enums\ImageSize;
use App\Modules\Catalog\Domain\Enums\ImageStatus;
use App\Modules\Catalog\Domain\Models\Image;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Makes the three shop sizes of an image (thumb, card, full). Runs on Horizon queue "media", one at a time, because an
 * open picture needs a lot of memory. Safe to run twice: the same revision gives the same files under the same keys.
 */
final class ResizeImage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(
        public readonly string $imageId,
        public readonly int $revision,
    ) {
        $this->onQueue('media');
    }

    /** @return list<int> seconds before the second and third try */
    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(ImageFiles $files, EditsPictures $pictures, FinishRendering $finish): void
    {
        $image = Image::query()->find($this->imageId);
        if ($image === null || $image->revision !== $this->revision || $image->status !== ImageStatus::Processing) {
            // Deleted, done already, or a newer crop is on its way.
            return;
        }

        $this->allowMemory((int) config('catalog.media.memory_mb'));

        try {
            $contents = $files->read($image->original_key);
            $cleanedKey = null;
            if (! $image->original_cleaned) {
                $contents = $pictures->clean($contents);
                $cleanedKey = ImageFiles::originalKey($image->id);
                $files->savePrivate($cleanedKey, $contents, 'image/jpeg');
            }
            foreach ($pictures->shopSizes($contents, $image->crop) as $size => $file) {
                $files->saveSize(ImageFiles::sizeKey($image->id, $this->revision, ImageSize::from($size)), $file);
            }
        } catch (UnreadablePicture) {
            $finish->failed($this->imageId, $this->revision);

            return;
        }

        if (! $finish->done($this->imageId, $this->revision, $cleanedKey, strlen($contents))) {
            $this->tidyUp($files, $cleanedKey);
        }
    }

    public function failed(?Throwable $e): void
    {
        app(FinishRendering::class)->failed($this->imageId, $this->revision);
    }

    /** Another run of the same revision may have finished first; then the sizes are in use. */
    private function tidyUp(ImageFiles $files, ?string $cleanedKey): void
    {
        $image = Image::query()->find($this->imageId);
        $keys = $image?->rendered_revision === $this->revision ? [] : ImageFiles::sizeKeys($this->imageId, $this->revision);

        $files->delete(...array_filter([$cleanedKey, ...$keys]));
    }

    /** Only up, never down. */
    private function allowMemory(int $megabytes): void
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($limit > 0 && $limit < $megabytes * 1024 * 1024) {
            ini_set('memory_limit', "{$megabytes}M");
        }
    }
}
