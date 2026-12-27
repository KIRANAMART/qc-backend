<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Enums\ImageStatus;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\ImageUpload;
use App\Modules\Catalog\Infrastructure\Jobs\ResizeImage;

/** Uploads nobody finished, and images whose resize job got lost (for example when Redis was restarted). */
final class CleanUpMedia
{
    public function __construct(private readonly ImageFiles $files) {}

    /** @return array{uploads: int, images: int} */
    public function __invoke(): array
    {
        $counts = ['uploads' => 0, 'images' => 0];

        foreach (ImageUpload::query()->where('expires_at', '<', now()->subDay())->lazyById() as $upload) {
            $this->files->delete($upload->storage_key);
            $upload->delete();
            $counts['uploads']++;
        }

        foreach (Image::query()->where('status', ImageStatus::Processing)->where('updated_at', '<', now()->subHour())->lazyById() as $image) {
            ResizeImage::dispatch($image->id, $image->revision);
            $counts['images']++;
        }

        return $counts;
    }
}
