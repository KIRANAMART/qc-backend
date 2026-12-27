<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Partners\Domain\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A waiting request without sizes and photos; tests/Support/product-requests.php adds them.
 *
 * @extends Factory<VendorProductRequest>
 */
final class VendorProductRequestFactory extends Factory
{
    protected $model = VendorProductRequest::class;

    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'location_ids' => [],
            'sent_by_id' => strtolower((string) Str::ulid()),
            'sent_by_name' => 'Test Sender',
            'sent_at' => now(),
            'name' => 'Wanted '.fake()->unique()->numerify('######'),
            'unbranded' => true,
            'category_id' => fn (): string => Category::factory()->below(Category::factory()->create())->create()->id,
            'sold_as' => 'packed',
        ];
    }

    public function configure(): self
    {
        // The number and other defaults of the database.
        return $this->afterCreating(fn (VendorProductRequest $request) => $request->refresh());
    }
}
