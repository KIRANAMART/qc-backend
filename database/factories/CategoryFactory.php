<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Partners\Contracts\ProductGroup;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A main category by default; use below() for the other levels. It goes last among its neighbours.
 *
 * @extends Factory<Category>
 */
final class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        return [
            'name' => 'Category '.fake()->unique()->numerify('######'),
            'parent_id' => null,
            'slug' => fn (array $fields): string => Str::slug($fields['name']),
            'product_group' => fn (array $fields): ?ProductGroup => $fields['parent_id'] === null ? ProductGroup::Grocery : null,
            'food' => fn (array $fields): ?bool => $fields['parent_id'] === null ? true : null,
            'status' => 'active',
            'position' => fn (array $fields): int => 1 + (int) Category::query()->where('parent_id', $fields['parent_id'])->max('position'),
        ];
    }

    public function below(Category $parent): self
    {
        return $this->state(['parent_id' => $parent->id]);
    }

    public function hidden(): self
    {
        return $this->state(['status' => 'hidden']);
    }
}
