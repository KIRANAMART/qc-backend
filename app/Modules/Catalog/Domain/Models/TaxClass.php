<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Models;

use Database\Factories\TaxClassFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * An HSN code with its GST rate. Every product has exactly one. Prices include GST.
 *
 * @property string $name
 * @property string $hsn_code 4, 6 or 8 digits
 * @property float $gst_rate percent
 * @property string|null $note
 */
#[UseFactory(TaxClassFactory::class)]
final class TaxClass extends CatalogRecord
{
    /** @use HasFactory<TaxClassFactory> */
    use HasFactory;

    protected $table = 'catalog.tax_classes';

    protected $fillable = ['name', 'hsn_code', 'gst_rate', 'note'];

    protected function casts(): array
    {
        return [...parent::casts(), 'gst_rate' => 'float'];
    }
}
