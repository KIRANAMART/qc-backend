<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Application\Shared\CatalogAudit;
use App\Modules\Catalog\Domain\Models\Image;

final class ImageAudit
{
    public function __construct(private readonly CatalogAudit $audit) {}

    /** @return array<string, mixed> the audited fields as plain values */
    public static function snapshot(Image $image): array
    {
        return [
            'file_name' => $image->file_name,
            'alt_text' => $image->alt_text,
            'pixels' => "{$image->width} x {$image->height}",
            'crop' => $image->crop,
            'revision' => $image->revision,
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(string $action, Image $image, array $before = [], array $after = []): void
    {
        $this->audit->record($action, 'image', $image->id, $before, $after);
    }
}
