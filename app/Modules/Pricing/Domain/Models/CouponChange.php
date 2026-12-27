<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use App\Modules\Pricing\Domain\Enums\CouponAction;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One line of the history of a coupon. The database refuses to change or delete it.
 *
 * @property string $id
 * @property string $coupon_id
 * @property CouponAction $action
 * @property array<string, mixed>|null $before see CouponSnapshot
 * @property array<string, mixed>|null $after
 * @property string|null $actor_id
 * @property string|null $actor_name null = the system
 * @property string|null $note
 * @property Carbon $changed_at
 */
final class CouponChange extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'pricing.coupon_history';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['action' => CouponAction::class, 'before' => 'array', 'after' => 'array', 'changed_at' => 'datetime'];
    }
}
