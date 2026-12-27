<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Application\Categories\CustomerCategoryCache;
use App\Modules\Catalog\Domain\Models\Image;
use Illuminate\Validation\ValidationException;

/** PATCH /admin/v1/catalog/media/{image}: the alt text. An image on a product always needs one. */
final class UpdateImageText
{
    public function __construct(
        private readonly ChangeImage $change,
        private readonly FindImageUses $uses,
        private readonly CustomerCategoryCache $categories,
    ) {}

    /** @param  int|null  $version  null when it is saved with a product */
    public function __invoke(Image $image, ?string $altText, ?int $version): Image
    {
        return $this->change->run($image, $version, 'image.updated', function (Image $image) use ($altText): void {
            if ($altText === null && $this->uses->onProduct($image->id)) {
                throw ValidationException::withMessages(['alt_text' => 'Say in a few words what the picture shows.']);
            }
            $image->alt_text = $altText;
            // The customer category tree shows it.
            $this->categories->clearAfterCommit();
        });
    }
}
