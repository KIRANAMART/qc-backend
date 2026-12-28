<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use App\Modules\Inventory\Domain\Enums\AlertChannel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One message that a customer asked for, when one pack size can be bought again at one address. Turned off = deleted.
 *
 * @property string $id
 * @property string $customer_id
 * @property string $pack_size_id
 * @property string $product_id
 * @property string $store_id that serves the address
 * @property string $city_id
 * @property string|null $place_name "Home"
 * @property float $latitude
 * @property float $longitude
 * @property AlertChannel $channel
 * @property Carbon $asked_at
 * @property Carbon $ends_at
 * @property Carbon|null $check_at somebody has pieces again: look then, and send if they are still there
 * @property Carbon|null $sent_at the event with it is in the outbox
 */
final class StockAlert extends Model
{
    use HasUlids;

    protected $table = 'inventory.stock_alerts';

    protected $guarded = [];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'latitude' => 'float', 'longitude' => 'float', 'channel' => AlertChannel::class,
            'asked_at' => 'datetime', 'ends_at' => 'datetime', 'check_at' => 'datetime', 'sent_at' => 'datetime',
        ];
    }

    /** @return Builder<self> */
    public static function waiting(): Builder
    {
        return self::query()->whereNull('sent_at')->where('ends_at', '>', now());
    }

    public function isWaiting(): bool
    {
        return $this->sent_at === null && $this->ends_at->isFuture();
    }
}
