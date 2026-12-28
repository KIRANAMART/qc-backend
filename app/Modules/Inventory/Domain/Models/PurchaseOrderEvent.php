<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use App\Modules\Inventory\Domain\Enums\PurchaseOrderEventType;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $order_id
 * @property PurchaseOrderEventType $type
 * @property string|null $note
 * @property string|null $actor_name
 * @property Carbon $created_at
 */
final class PurchaseOrderEvent extends Model
{
    use HasUlids;

    public const UPDATED_AT = null;

    protected $table = 'inventory.purchase_order_events';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['type' => PurchaseOrderEventType::class, 'created_at' => 'datetime'];
    }
}
