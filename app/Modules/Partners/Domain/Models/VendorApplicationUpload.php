<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Models;

use App\Modules\Partners\Domain\Enums\DocumentType;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An upload link that was given out. Becomes a VendorApplicationDocument when the file is checked, then this
 * row goes away. Nobody can open a file that was not checked.
 *
 * @property string $id
 * @property string $application_id
 * @property DocumentType $type
 * @property string $file_name
 * @property string $storage_key
 * @property Carbon $expires_at end of the link
 */
final class VendorApplicationUpload extends Model
{
    use HasUlids;

    protected $table = 'partners.vendor_application_uploads';

    protected $fillable = ['application_id', 'type', 'file_name', 'storage_key', 'expires_at'];

    protected $hidden = ['storage_key'];

    protected function casts(): array
    {
        return ['type' => DocumentType::class, 'expires_at' => 'datetime'];
    }
}
