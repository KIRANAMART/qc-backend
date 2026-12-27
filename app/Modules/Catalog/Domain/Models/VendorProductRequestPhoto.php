<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use App\Modules\Catalog\Domain\Enums\RequestPhotoKind;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * A photo of the vendor. It stays private and outside the media library; an approval copies it there.
 *
 * @property string $id
 * @property string $request_id
 * @property int $position
 * @property RequestPhotoKind $kind
 * @property string $file_name
 * @property string $storage_key
 * @property string $mime_type
 * @property int $width
 * @property int $height
 * @property int $size_bytes
 * @property string $checksum sha256 of the file
 * @property string|null $image_id its copy in the media library
 */
final class VendorProductRequestPhoto extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'catalog.product_request_photos';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'kind' => RequestPhotoKind::class,
            'width' => 'integer',
            'height' => 'integer',
            'size_bytes' => 'integer',
        ];
    }
}
