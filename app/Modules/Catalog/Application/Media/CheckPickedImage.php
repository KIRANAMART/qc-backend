<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Enums\ImagePurpose;
use App\Modules\Catalog\Domain\Enums\ImageStatus;
use App\Modules\Catalog\Domain\Models\Image;
use Illuminate\Validation\ValidationException;

/** Can this library image be the picture of a category or brand? Call it inside CatalogTransaction. */
final class CheckPickedImage
{
    /** @param  string|null  $savedId  the image it has now; keeping it is always fine */
    public function __invoke(?string $imageId, ?string $savedId, ImagePurpose $purpose): void
    {
        if ($imageId === null || $imageId === $savedId) {
            return;
        }

        $image = Image::query()->find($imageId);
        $min = $purpose->minPixels();
        $problem = match (true) {
            $image === null => 'This image is not in the library any more. Pick another one.',
            $image->status === ImageStatus::Failed && $image->rendered_revision === null => "{$image->file_name} could not be read. Pick another one.",
            $image->usablePixels() < $min => "{$image->file_name} is too small. Use at least {$min} x {$min} px.",
            default => null,
        };
        if ($problem !== null) {
            throw ValidationException::withMessages(['image_id' => $problem]);
        }
    }
}
