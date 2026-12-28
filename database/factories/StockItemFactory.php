<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Inventory\Domain\Models\StockItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * An empty shelf. Pieces need a movement, see stockWith() in tests/Support/inventory.php.
 *
 * @extends Factory<StockItem>
 */
final class StockItemFactory extends Factory
{
    protected $model = StockItem::class;

    public function definition(): array
    {
        $id = fn (): string => strtolower((string) Str::ulid());

        return ['store_id' => $id(), 'city_id' => $id(), 'pack_size_id' => $id(), 'product_id' => $id()];
    }
}
