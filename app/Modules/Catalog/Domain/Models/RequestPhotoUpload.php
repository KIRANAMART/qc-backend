<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A photo a vendor uploaded for a product request that is not sent yet. Sending moves it to the request, with the same id.
 *
 * @property string $id
 * @property string $vendor_id
 * @property string $file_name
 * @property string|null $incoming_key where the browser sends it; null once checked
 * @property Carbon $expires_at of the upload link
 * @property Carbon|null $checked_at set = the fields below are filled
 * @property string|null $storage_key
 * @property string|null $mime_type
 * @property int|null $width
 * @property int|null $height
 * @property int|null $size_bytes
 * @property string|null $checksum
 */
final class RequestPhotoUpload extends Model
{
    use HasUlids;

    protected $table = 'catalog.request_photo_uploads';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'checked_at' => 'datetime', 'width' => 'integer', 'height' => 'integer', 'size_bytes' => 'integer'];
    }
}
