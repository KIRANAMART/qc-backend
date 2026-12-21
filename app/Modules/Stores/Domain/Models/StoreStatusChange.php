<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Models;

use App\Modules\Stores\Domain\Enums\StoreCloseReason;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One use of the open / close switch. Append-only.
 *
 * @property string $id
 * @property string $store_id
 * @property StoreStatus $from_status
 * @property StoreStatus $to_status
 * @property StoreCloseReason|null $reason only when closed
 * @property string|null $note staff only
 * @property string|null $changed_by_id
 * @property string|null $changed_by_name
 * @property Carbon $changed_at
 */
final class StoreStatusChange extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'stores.store_status_changes';

    protected $fillable = ['store_id', 'from_status', 'to_status', 'reason', 'note', 'changed_by_id', 'changed_by_name', 'changed_at'];

    protected function casts(): array
    {
        return [
            'from_status' => StoreStatus::class,
            'to_status' => StoreStatus::class,
            'reason' => StoreCloseReason::class,
            'changed_at' => 'datetime',
        ];
    }
}
