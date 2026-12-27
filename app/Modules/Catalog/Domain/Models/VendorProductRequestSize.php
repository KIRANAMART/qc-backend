<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use App\Modules\Catalog\Domain\Enums\PackUnit;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

/**
 * A pack size the vendor asks for.
 *
 * @property string $id
 * @property string $request_id
 * @property int $position
 * @property float $size
 * @property PackUnit $unit
 * @property int $mrp_paise as printed; for loose items the usual price
 * @property string|null $barcode
 * @property string|null $variant_id the pack size it became
 * @property bool $added staff added it to the product; false = the product had it
 */
final class VendorProductRequestSize extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'catalog.product_request_sizes';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'size' => 'float',
            'unit' => PackUnit::class,
            'mrp_paise' => 'integer',
            'added' => 'boolean',
        ];
    }

    /** "500 ml" */
    public function label(): string
    {
        return $this->size.' '.$this->unit->value;
    }
}
