<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Prices that are worked out again in the background.
 *
 * @property string $id
 * @property string|null $rule_id
 * @property string $reason
 * @property list<string> $store_ids
 * @property list<string> $pack_size_ids
 * @property int $position
 * @property int $changed
 * @property string|null $actor_id
 * @property string|null $actor_name
 * @property Carbon|null $finished_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class PriceUpdate extends Model
{
    use HasUlids;

    protected $table = 'pricing.price_updates';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['store_ids' => 'array', 'pack_size_ids' => 'array', 'position' => 'integer', 'changed' => 'integer', 'finished_at' => 'datetime'];
    }
}
