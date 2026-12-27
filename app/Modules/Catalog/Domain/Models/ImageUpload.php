<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use App\Modules\Catalog\Domain\Enums\ImagePurpose;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A file on its way to the bucket, not checked yet.
 *
 * @property string $id
 * @property string $file_name
 * @property ImagePurpose $used_for
 * @property string $storage_key
 * @property string|null $staff_id
 * @property Carbon $expires_at of the upload link
 */
final class ImageUpload extends Model
{
    use HasUlids;

    protected $table = 'catalog.image_uploads';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['used_for' => ImagePurpose::class, 'expires_at' => 'datetime'];
    }
}
