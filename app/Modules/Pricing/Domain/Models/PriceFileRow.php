<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Models;

use App\Modules\Pricing\Domain\Enums\PriceFileRowStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * One line of a price file for one store.
 *
 * @property int $id
 * @property string $price_file_id
 * @property int $line
 * @property array<string, string> $cells
 * @property PriceFileRowStatus $status
 * @property string|null $problem_column
 * @property string|null $problem
 * @property string|null $store_id
 * @property string|null $pack_size_id
 * @property int $version
 * @property int|null $old_price_paise
 * @property int|null $new_price_paise
 * @property bool $to_rule
 * @property int|null $cost_paise
 * @property string|null $note
 * @property string|null $look_again
 */
final class PriceFileRow extends Model
{
    public $timestamps = false;

    protected $table = 'pricing.price_file_rows';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'line' => 'integer', 'cells' => 'array', 'status' => PriceFileRowStatus::class, 'version' => 'integer', 'old_price_paise' => 'integer', 'new_price_paise' => 'integer',
            'to_rule' => 'boolean', 'cost_paise' => 'integer',
        ];
    }
}
