<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Catalog\Domain\Models\Image;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A finished picture of 1000 x 1000 px, without files.
 *
 * @extends Factory<Image>
 */
final class ImageFactory extends Factory
{
    protected $model = Image::class;

    public function definition(): array
    {
        $name = fake()->unique()->numerify('picture-######');

        return [
            'file_name' => "{$name}.jpg",
            'alt_text' => null,
            'status' => 'ready',
            'original_key' => "catalog/originals/{$name}",
            'original_cleaned' => true,
            'mime_type' => 'image/jpeg',
            'width' => 1000,
            'height' => 1000,
            'size_bytes' => 200_000,
            'checksum' => hash('sha256', $name),
            'revision' => 1,
            'rendered_revision' => 1,
        ];
    }

    public function processing(): self
    {
        return $this->state(['status' => 'processing', 'rendered_revision' => null]);
    }

    public function failed(): self
    {
        return $this->state(['status' => 'failed', 'rendered_revision' => null]);
    }
}
