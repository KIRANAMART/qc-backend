<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\AttributeValue;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * An own text attribute for all categories; use choice() for one with values.
 *
 * @extends Factory<Attribute>
 */
final class AttributeFactory extends Factory
{
    protected $model = Attribute::class;

    public function definition(): array
    {
        return [
            'name' => 'Attribute '.fake()->unique()->numerify('######'),
            'code' => fn (array $fields): string => Str::slug($fields['name'], '_'),
            'type' => 'text',
            'belongs_to' => 'product',
            'used_in' => 'all_categories',
            'built_in' => false,
            'required' => false,
            'status' => 'active',
        ];
    }

    public function choice(string ...$labels): self
    {
        return $this->state(['type' => 'choice'])->afterCreating(function (Attribute $attribute) use ($labels): void {
            foreach (array_values($labels) as $index => $label) {
                AttributeValue::query()->create(['attribute_id' => $attribute->id, 'label' => $label, 'position' => $index + 1]);
            }
        });
    }
}
