<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Models\Image;

/** Adds the addresses and the number of places, with one lookup for the whole page. */
final class DescribeImages
{
    public function __construct(
        private readonly ImageFiles $files,
        private readonly FindImageUses $uses,
    ) {}

    public function one(Image $image): ImageView
    {
        return $this->many([$image])[0];
    }

    /**
     * @param  list<Image>  $images
     * @return list<ImageView>
     */
    public function many(array $images): array
    {
        $uses = $this->uses->count(array_map(fn (Image $image): string => $image->id, $images));

        return array_map(fn (Image $image): ImageView => new ImageView(
            $image, $this->files->urls($image->id, $image->rendered_revision), $uses[$image->id] ?? 0,
        ), $images);
    }
}
