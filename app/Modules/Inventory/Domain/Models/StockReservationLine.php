<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use App\Modules\Inventory\Contracts\Stock\StockLine;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $reservation_id
 * @property string $stock_item_id
 * @property string $pack_size_id
 * @property string|null $listing_id as ordered; the vendor may have taken it off its list since
 * @property string|null $store_id
 * @property int $quantity as ordered
 * @property int $held still reserved: the quantity, or 0 when it is packed or free again
 * @property int|null $packed pieces in the bag, null = not packed yet
 * @property-read StockReservation $reservation
 */
final class StockReservationLine extends Model
{
    use HasUlids;

    protected $table = 'inventory.stock_reservation_lines';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'held' => 'integer', 'packed' => 'integer'];
    }

    /** @return BelongsTo<StockReservation, $this> */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(StockReservation::class, 'reservation_id');
    }

    public function asOrdered(): StockLine
    {
        return new StockLine($this->pack_size_id, $this->listing_id, $this->store_id, $this->quantity);
    }
}
