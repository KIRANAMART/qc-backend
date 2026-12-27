<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Domain\Models\Image;

final class SummarizeImages
{
    public function __construct(private readonly ImageFiles $files) {}

    public function one(Image $image): ImageSummary
    {
        return new ImageSummary($image->id, $image->file_name, $image->alt_text, $image->status, $this->files->urls($image->id, $image->rendered_revision));
    }

    /**
     * With one lookup for the whole page.
     *
     * @param  array<string|null>  $ids
     * @return array<string, ImageSummary> by image id
     */
    public function many(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids)));

        return $ids === [] ? [] : Image::query()->findMany($ids)
            ->mapWithKeys(fn (Image $image): array => [$image->id => $this->one($image)])->all();
    }
}
