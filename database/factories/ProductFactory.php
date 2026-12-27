<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An active product with one pack size of 500 g, in a new sub-category. It skips the rules, so it may miss fields.
 *
 * @extends Factory<Product>
 */
final class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'name' => 'Product '.fake()->unique()->numerify('######'),
            'category_id' => fn (): string => Category::factory()->below(Category::factory()->create())->create()->id,
            'sold_as' => 'packed',
            'status' => 'active',
            'status_changed_at' => now(),
        ];
    }

    public function configure(): self
    {
        return $this->afterCreating(function (Product $product): void {
            $product->refresh();
            if ($product->variants()->doesntExist()) {
                self::addPackSize($product);
            }
        });
    }

    public function draft(): self
    {
        return $this->state(['status' => 'draft']);
    }

    /** @param  array<string, mixed>  $fields */
    public static function addPackSize(Product $product, array $fields = []): ProductVariant
    {
        $position = $product->variants()->count() + 1;

        return ProductVariant::query()->create([
            'product_id' => $product->id, 'position' => $position, 'size' => 500, 'unit' => 'g', 'mrp_paise' => 5000,
            'sku' => $product->displayNumber()."-{$position}", 'status' => 'active', ...$fields,
        ]);
    }
}
