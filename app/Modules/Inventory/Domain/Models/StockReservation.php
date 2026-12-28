<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use App\Modules\Inventory\Domain\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The pieces that one order keeps. Written only by Application\Reservations, always with the row locked first and the stock items after it.
 *
 * @property string $id
 * @property string $order_id
 * @property string $order_number
 * @property string $customer_id
 * @property ReservationStatus $status
 * @property Carbon|null $expires_at only while the customer pays
 * @property Carbon $reserved_at
 * @property Carbon|null $committed_at
 * @property Carbon|null $ended_at
 */
final class StockReservation extends Model
{
    use HasUlids;

    protected $table = 'inventory.stock_reservations';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['status' => ReservationStatus::class, 'expires_at' => 'datetime', 'reserved_at' => 'datetime', 'committed_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    /** @return HasMany<StockReservationLine, $this> */
    public function lines(): HasMany
    {
        return $this->hasMany(StockReservationLine::class, 'reservation_id')->orderBy('id');
    }
}
