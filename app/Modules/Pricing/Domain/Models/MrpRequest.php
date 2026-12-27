<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use App\Modules\Pricing\Domain\Enums\MrpRejectReason;
use App\Modules\Pricing\Domain\Enums\MrpRequestStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property int $number
 * @property string $vendor_id
 * @property string $product_id
 * @property string $pack_size_id
 * @property int $old_mrp_paise
 * @property int $mrp_paise
 * @property string $photo_key
 * @property MrpRequestStatus $status
 * @property MrpRejectReason|null $reject_reason
 * @property string|null $message
 * @property string|null $sent_by_id
 * @property string|null $sent_by_name
 * @property string|null $decided_by_id
 * @property string|null $decided_by_name
 * @property Carbon|null $decided_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class MrpRequest extends Model
{
    use HasUlids;

    protected $table = 'pricing.mrp_requests';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['number' => 'integer', 'old_mrp_paise' => 'integer', 'mrp_paise' => 'integer', 'status' => MrpRequestStatus::class, 'reject_reason' => MrpRejectReason::class, 'decided_at' => 'datetime'];
    }

    /** MR-000031 */
    public function displayNumber(): string
    {
        return sprintf('MR-%06d', $this->number);
    }
}
