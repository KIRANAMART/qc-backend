<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Enums\ImageStatus;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\ImageUpload;
use App\Modules\Catalog\Domain\Models\RequestPhotoUpload;
use App\Modules\Catalog\Infrastructure\Jobs\ResizeImage;
use Illuminate\Database\Eloquent\Builder;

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
        $counts['uploads'] += $this->requestPhotos();

        foreach (Image::query()->where('status', ImageStatus::Processing)->where('updated_at', '<', now()->subHour())->lazyById() as $image) {
            ResizeImage::dispatch($image->id, $image->revision);
            $counts['images']++;
        }

        return $counts;
    }

    /** Photos of vendors: never arrived, or checked but not sent with a product request. */
    private function requestPhotos(): int
    {
        $count = 0;

        foreach ($this->oldRequestPhotos()->lazyById() as $upload) {
            // The row first: a request that is sent right now takes it, and then the file stays.
            if ($this->oldRequestPhotos()->whereKey($upload->id)->delete() === 1) {
                $this->files->delete(...array_values(array_filter([$upload->incoming_key, $upload->storage_key])));
                $count++;
            }
        }

        return $count;
    }

    /** @return Builder<RequestPhotoUpload> */
    private function oldRequestPhotos(): Builder
    {
        return RequestPhotoUpload::query()->where(fn (Builder $any) => $any
            ->where(fn (Builder $incoming) => $incoming->whereNull('checked_at')->where('expires_at', '<', now()->subDay()))
            ->orWhere('checked_at', '<', now()->subDays((int) config('catalog.vendors.keep_photo_days'))));
    }
}
