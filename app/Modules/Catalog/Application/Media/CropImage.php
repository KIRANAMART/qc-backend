<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Enums\ImageStatus;
use App\Modules\Catalog\Domain\Models\Image;
use Illuminate\Validation\ValidationException;

/** POST /admin/v1/catalog/media/{image}/crop: a square of the original; null = the whole picture again. */
final class CropImage
{
    public function __construct(
        private readonly ChangeImage $change,
        private readonly FindImageUses $uses,
    ) {}

    /** @param  array{x: int, y: int, size: int, rotate: int}|null  $crop */
    public function __invoke(Image $image, ?array $crop, int $version): Image
    {
        return $this->change->run($image, $version, 'image.cropped', function (Image $image) use ($crop): void {
            if ($image->status === ImageStatus::Failed && $image->rendered_revision === null) {
                throw MediaException::unreadable();
            }
            // Compared by value: the database gives the keys back in another order.
            if ($crop == $image->crop && $image->status !== ImageStatus::Failed) {
                return;
            }

            $image->crop = $crop;
            $this->check($image, $crop);
            $this->change->renderAgain($image);
        });
    }

    /** @param  array{x: int, y: int, size: int, rotate: int}|null  $crop */
    private function check(Image $image, ?array $crop): void
    {
        $sideways = $crop !== null && in_array($crop['rotate'], [90, 270], true);
        [$width, $height] = $sideways ? [$image->height, $image->width] : [$image->width, $image->height];
        if ($crop !== null && ($width < $crop['x'] + $crop['size'] || $height < $crop['y'] + $crop['size'])) {
            throw ValidationException::withMessages(['crop' => 'The crop is outside the picture.']);
        }

        $min = $this->uses->minPixels($image->id);
        if ($image->usablePixels() < $min) {
            throw ValidationException::withMessages(['crop' => "Keep at least {$min} x {$min} px."]);
        }
    }
}
