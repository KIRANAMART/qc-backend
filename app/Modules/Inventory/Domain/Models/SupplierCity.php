<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A city a supplier delivers to.
 *
 * @property string $supplier_id
 * @property string $city_id
 */
final class SupplierCity extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'inventory.supplier_cities';

    protected $primaryKey = 'supplier_id';

    protected $keyType = 'string';

    protected $guarded = [];
}
