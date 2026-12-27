<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Media;

use App\Modules\Catalog\Application\Categories\CustomerCategoryCache;
use App\Modules\Catalog\Application\Products\RecordProductChange;
use App\Modules\Catalog\Domain\Enums\ImageStatus;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductImage;
use App\Modules\Catalog\Infrastructure\Jobs\DeleteImageFiles;
use Illuminate\Support\Facades\DB;

/** The shop sizes are on the disk: from now on everybody sees them. */
final class FinishRendering
{
    public function __construct(
        private readonly RecordProductChange $products,
        private readonly CustomerCategoryCache $categories,
    ) {}

    /**
     * @param  string|null  $cleanedKey  the cleaned original, when this run made it
     * @return bool false when the image was changed or deleted in the meantime, so the new files are of no use
     */
    public function done(string $imageId, int $revision, ?string $cleanedKey, int $cleanedBytes = 0): bool
    {
        return DB::transaction(function () use ($imageId, $revision, $cleanedKey, $cleanedBytes): bool {
            $image = Image::query()->lockForUpdate()->find($imageId);
            if ($image === null || $image->revision !== $revision || $image->status !== ImageStatus::Processing) {
                return false;
            }

            if ($image->rendered_revision !== null && $image->rendered_revision !== $revision) {
                // Pages opened a moment ago still point to the old sizes.
                DeleteImageFiles::dispatch(ImageFiles::sizeKeys($image->id, $image->rendered_revision))
                    ->delay(now()->addDay())->afterCommit();
            }
            if ($cleanedKey !== null) {
                DeleteImageFiles::dispatch([$image->original_key])->afterCommit();
                $image->original_key = $cleanedKey;
                $image->original_cleaned = true;
                $image->mime_type = 'image/jpeg';
                $image->size_bytes = $cleanedBytes;
            }

            $image->status = ImageStatus::Ready;
            $image->rendered_revision = $revision;
            $image->save();
            $this->tellOthers($image);

            return true;
        });
    }

    public function failed(string $imageId, int $revision): void
    {
        Image::query()->whereKey($imageId)->where('revision', $revision)->where('status', ImageStatus::Processing)
            ->update(['status' => ImageStatus::Failed]);
    }

    private function tellOthers(Image $image): void
    {
        $productIds = ProductImage::query()->where('image_id', $image->id)->pluck('product_id');
        foreach (Product::query()->with('variants')->whereKey($productIds)->orderBy('id')->get() as $product) {
            $this->products->updated($product, ['images']);
        }

        if (Category::query()->where('image_id', $image->id)->exists()) {
            $this->categories->clearAfterCommit();
        }
    }
}
