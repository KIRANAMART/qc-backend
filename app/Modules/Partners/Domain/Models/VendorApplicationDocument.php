<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Models;

use App\Modules\Partners\Domain\Enums\DocumentMark;
use App\Modules\Partners\Domain\Enums\DocumentType;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One KYC file. A newer file sets replaced_at on this one and gets its own row (KAN-316).
 *
 * @property string $id
 * @property string $application_id
 * @property DocumentType $type
 * @property string $file_name
 * @property string $mime_type
 * @property int $size_bytes
 * @property string $storage_key key in the private bucket, never in a response
 * @property Carbon $uploaded_at
 * @property Carbon|null $replaced_at
 * @property DocumentMark $mark
 * @property string|null $marked_by_id
 * @property string|null $marked_by_name
 * @property Carbon|null $marked_at
 */
final class VendorApplicationDocument extends Model
{
    use HasUlids;

    protected $table = 'partners.vendor_application_documents';

    protected $fillable = ['application_id', 'type', 'file_name', 'mime_type', 'size_bytes', 'storage_key', 'uploaded_at', 'mark'];

    protected $hidden = ['storage_key'];

    protected $attributes = ['mark' => 'to_check'];

    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'size_bytes' => 'integer',
            'uploaded_at' => 'datetime',
            'replaced_at' => 'datetime',
            'mark' => DocumentMark::class,
            'marked_at' => 'datetime',
        ];
    }

    public function markAs(DocumentMark $mark, ?string $staffId, ?string $staffName): void
    {
        $checked = $mark !== DocumentMark::ToCheck;

        $this->forceFill([
            'mark' => $mark,
            'marked_by_id' => $checked ? $staffId : null,
            'marked_by_name' => $checked ? $staffName : null,
            'marked_at' => $checked ? now() : null,
        ])->save();
    }
}
