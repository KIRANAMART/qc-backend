<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use App\Modules\Catalog\Domain\Enums\ImageStatus;
use Database\Factories\ImageFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * A picture of the media library. Products, categories and brands point to it, so a new crop or picture shows
 * everywhere.
 *
 * @property string $file_name
 * @property string|null $alt_text
 * @property ImageStatus $status
 * @property string $original_key
 * @property bool $original_cleaned saved again upright and without camera and place data
 * @property string $mime_type
 * @property int $width of the upright original
 * @property int $height
 * @property int $size_bytes
 * @property string $checksum
 * @property array{x: int, y: int, size: int, rotate: int}|null $crop
 * @property int $revision the picture and crop that should be shown
 * @property int|null $rendered_revision the one whose shop sizes exist; null = none yet
 * @property string|null $created_by_id
 * @property string|null $created_by_name
 */
#[UseFactory(ImageFactory::class)]
final class Image extends CatalogRecord
{
    /** @use HasFactory<ImageFactory> */
    use HasFactory;

    protected $table = 'catalog.images';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'status' => ImageStatus::class,
            'original_cleaned' => 'boolean',
            'width' => 'integer',
            'height' => 'integer',
            'size_bytes' => 'integer',
            'crop' => 'array',
            'revision' => 'integer',
            'rendered_revision' => 'integer',
        ];
    }

    /** The shorter side a customer can zoom into: of the crop, or of the whole picture. */
    public function usablePixels(): int
    {
        return $this->crop['size'] ?? min($this->width, $this->height);
    }
}
