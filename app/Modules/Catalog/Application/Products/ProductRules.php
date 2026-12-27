<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Enums\AttributeOwner;
use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Enums\ImagePurpose;
use App\Modules\Catalog\Domain\Enums\ImageStatus;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Enums\SoldAs;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\TaxClass;

/** Rules that need the database, for drafts too. Call it inside ProductTransaction. What is still missing: ProductGaps. */
final class ProductRules
{
    public function __construct(
        private readonly PackSizeRules $packSizes,
        private readonly AnswerRules $answers,
    ) {}

    /** @param  Product|null  $saved  the product being edited */
    public function check(ProductData $data, ProductContext $context, ?Product $saved = null): void
    {
        $errors = new ProductErrors;

        $this->checkBasics($data, $context, $saved, $errors);
        $this->checkName($data, $saved, $errors);
        $this->packSizes->check($data, $context, $saved, $errors);
        $this->answers->check($data->answers, $context->askedIn($data->categoryId, AttributeOwner::Product), 'attributes', $errors);
        $this->checkImages($data, $saved, $errors);

        $errors->throwIfAny();
    }

    private function checkBasics(ProductData $data, ProductContext $context, ?Product $saved, ProductErrors $errors): void
    {
        $category = $context->tree->find($data->categoryId);
        if ($category === null) {
            $errors->add('category_id', 'This category does not exist any more. Pick another one.');
        } elseif ($category->parent_id === null || $context->tree->childrenOf($category->id) !== []) {
            $errors->add('category_id', 'Pick a category at the end of a branch, on level 2 or 3.');
        }

        $brand = $data->brandId === null ? null : Brand::query()->find($data->brandId);
        if ($data->brandId !== null && $brand === null) {
            $errors->add('brand_id', 'This brand does not exist any more. Pick another one.');
        } elseif ($brand?->status === CatalogStatus::Hidden && $brand->id !== $saved?->brand_id) {
            $errors->add('brand_id', "{$brand->name} is hidden. Show the brand first or pick another one.");
        }

        if ($data->taxClassId !== null && ! TaxClass::query()->whereKey($data->taxClassId)->exists()) {
            $errors->add('tax_class_id', 'This tax class does not exist any more. Pick another one.');
        }

        if ($saved !== null && $data->soldAs !== $saved->sold_as) {
            $errors->add('sold_as', 'Packed or loose can\'t change after the product was created.');
        }
        if ($data->soldAs === SoldAs::Loose && ! $data->label->isEmpty()) {
            $errors->add('label', 'Loose items have no label details.');
        }
        if ($context->isMedicine($data->categoryId)) {
            if ($data->soldAs === SoldAs::Loose) {
                $errors->add('sold_as', 'Medicines are only sold in closed packs.');
            }
        } elseif ($data->noPrescriptionNeeded) {
            $errors->add('no_prescription_needed', 'Only for medicines.');
        }

        $from = $saved === null ? ProductStatus::Draft : $saved->status;
        if ($from === ProductStatus::Draft && $data->status === ProductStatus::Hidden) {
            $errors->add('status', 'A draft is not on sale yet. Pick Draft or Active.');
        } elseif ($from !== ProductStatus::Draft && $data->status === ProductStatus::Draft) {
            $errors->add('status', 'It was on sale, so it can\'t be a draft again. Pick Active or Hidden.');
        }
    }

    /** Unique together with the brand. */
    private function checkName(ProductData $data, ?Product $saved, ProductErrors $errors): void
    {
        $same = Product::query()->with('brand')
            ->whereRaw('lower(name) = lower(?)', [$data->name])
            ->where('brand_id', $data->brandId)
            ->when($saved !== null, fn ($query) => $query->whereKeyNot($saved?->id))
            ->first();

        if ($same !== null) {
            $errors->duplicate('name', $same->brand === null
                ? 'There is already a product with this name and no brand.'
                : "{$same->brand->name} already has a product with this name.", $same);
        }
    }

    private function checkImages(ProductData $data, ?Product $saved, ProductErrors $errors): void
    {
        $images = Image::query()->findMany(array_map(fn (ProductImageData $image): string => $image->imageId, $data->images))->keyBy('id');
        $had = $saved === null ? [] : $saved->images->pluck('image_id')->all();
        $min = ImagePurpose::Product->minPixels();

        foreach ($data->images as $index => $row) {
            $image = $images->get($row->imageId);
            if ($image === null) {
                $errors->add("images.{$index}.image_id", 'This image is not in the library any more. Remove it.');
            } elseif (! in_array($image->id, $had, true) && $image->status === ImageStatus::Failed && $image->rendered_revision === null) {
                $errors->add("images.{$index}.image_id", "{$image->file_name} could not be read. Replace or remove it.");
            } elseif ($image->usablePixels() < $min) {
                $errors->add("images.{$index}.image_id", "{$image->file_name} is too small. Use at least {$min} x {$min} px.");
            }
            if ($row->packSizeIndex !== null && ! isset($data->packSizes[$row->packSizeIndex])) {
                $errors->add("images.{$index}.pack_size_index", 'Pick one of the pack sizes, or all sizes.');
            }
        }
    }
}
