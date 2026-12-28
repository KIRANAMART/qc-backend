<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $order_id
 * @property int $position
 * @property string $pack_size_id
 * @property string $product_id
 * @property string $product_name with the size, as on the day of the order
 * @property string $sku
 * @property string|null $hsn_code
 * @property int $pieces
 * @property int $price_paise of one piece, without GST
 * @property int $gst_bps
 * @property int $goods_paise
 * @property int $gst_paise
 * @property int $received_pieces
 */
final class PurchaseOrderLine extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'inventory.purchase_order_lines';

    protected $guarded = [];

    protected function casts(): array
    {
        return array_fill_keys(['position', 'pieces', 'price_paise', 'gst_bps', 'goods_paise', 'gst_paise', 'received_pieces'], 'integer');
    }

    /** Never below 0: a supplier may bring a few more. */
    public function missing(): int
    {
        return max(0, $this->pieces - $this->received_pieces);
    }

    /** How many more we may keep. */
    public function mayStillKeep(): int
    {
        return max(0, (int) ceil($this->pieces * (100 + (int) config('inventory.receipts.extra_percent')) / 100) - $this->received_pieces);
    }
}
