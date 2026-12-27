<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Application\Listings\CheckPickedLocations;
use App\Modules\Catalog\Application\Listings\FindProductToSell;
use App\Modules\Catalog\Application\Listings\ShopCategories;
use App\Modules\Catalog\Application\Products\PackSizeRules;
use App\Modules\Catalog\Application\Products\ProductContext;
use App\Modules\Catalog\Application\Products\ProductErrors;
use App\Modules\Catalog\Domain\Enums\AttributeType;
use App\Modules\Catalog\Domain\Enums\ProductRequestStatus;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Enums\SoldAs;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Catalog\Domain\Models\VendorProductRequestSize;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Database\Eloquent\Builder;

/** Rules of the request form that need the database. The photos are checked in PickPhotos. */
final class RequestRules
{
    public function __construct(
        private readonly FindProductToSell $shelf,
        private readonly CheckPickedLocations $locations,
    ) {}

    public function check(RequestData $data, VendorShop $shop, ProductContext $context, ProductErrors $errors): void
    {
        $category = $context->tree->find($data->categoryId);
        if ($category === null || ! $context->tree->isVisible($category) || ! ShopCategories::holdsProducts($context->tree, $category)) {
            $errors->add('category_id', 'Pick a category from the list.');
        } else {
            $this->shelf->checkGroup($shop, $category);
            $this->checkAnswers($data, $context, $errors);
        }

        if ($context->isMedicine($data->categoryId)) {
            if ($data->soldAs === SoldAs::Loose) {
                $errors->add('sold_as', 'Medicines are only sold in closed packs.');
            }
            if (! $data->noPrescriptionNeeded) {
                $errors->add('no_prescription_needed', 'We only sell medicines that need no prescription.');
            }
        }
        if ($data->soldAs === SoldAs::Loose && array_filter($data->label) !== []) {
            $errors->add('label', 'Loose items have no label details.');
        }

        $this->checkSizes($data, $errors);
        $this->checkBarcodes($data, $shop, $errors);
        ($this->locations)($shop, $data->locationIds, $errors);
    }

    private function checkAnswers(RequestData $data, ProductContext $context, ProductErrors $errors): void
    {
        $asked = array_column(array_map(fn (Attribute $attribute): array => [$attribute->code, $attribute],
            array_filter($context->askedIn($data->categoryId), fn (Attribute $attribute): bool => $attribute->built_in)), 1, 0);

        foreach ($data->answers as $code => $answer) {
            $attribute = $asked[$code] ?? null;
            if ($attribute === null) {
                if ($answer !== null) {
                    $errors->add($code, 'This is not asked in this category.');
                }
            } elseif ($answer === null) {
                $errors->add($code, $attribute->type === AttributeType::Choice ? 'Pick one.' : 'Enter the number of days.');
            } elseif ($attribute->type === AttributeType::Choice && ! $attribute->values->contains('code', $answer)) {
                $errors->add($code, 'Pick one of the list.');
            } elseif ($attribute->type === AttributeType::Number && ($answer < $attribute->min_value || $answer > $attribute->max_value)) {
                $errors->add($code, "Enter a whole number from {$attribute->min_value} to {$attribute->max_value}.");
            }
        }
    }

    /** 0.5 l is the same as 500 ml. */
    private function checkSizes(RequestData $data, ProductErrors $errors): void
    {
        $seen = [];
        foreach ($data->sizes as $index => $size) {
            $amount = $size->unit->amount($size->size);
            if (isset($seen[$amount])) {
                $errors->add("sizes.{$index}.size", "Same as {$seen[$amount]}.");
            }
            $seen[$amount] ??= $size->label();
        }
    }

    /**
     * A barcode of a product on sale is no new product. Drafts and hidden products don't stop the request: our staff see
     * them next to it.
     */
    private function checkBarcodes(RequestData $data, VendorShop $shop, ProductErrors $errors): void
    {
        $codes = [];
        foreach ($data->sizes as $index => $size) {
            if ($size->barcode === null) {
                continue;
            }
            if ($data->soldAs === SoldAs::Loose) {
                $errors->add("sizes.{$index}.barcode", 'Loose items have no barcode.');
            }
            $key = PackSizeRules::barcodeKey($size->barcode);
            if (in_array($key, $codes, true)) {
                $errors->add("sizes.{$index}.barcode", 'You used this barcode twice.');
            }
            $codes[$index] = $key;
        }
        if ($codes === []) {
            return;
        }

        $same = fn (Builder $query) => $query->whereIn($query->raw("lpad(barcode, 14, '0')"), array_values($codes));
        $key = fn (ProductVariant|VendorProductRequestSize $size): string => PackSizeRules::barcodeKey((string) $size->barcode);
        $catalog = ProductVariant::query()->with('product')->where($same)->get()->keyBy($key);
        $waiting = VendorProductRequest::query()->where('vendor_id', $shop->id)->where('status', ProductRequestStatus::Waiting)
            ->whereIn('id', VendorProductRequestSize::query()->select('request_id')->where($same))->with('sizes')->get();

        foreach ($codes as $index => $code) {
            $product = $catalog->get($code)?->product;
            $sent = $waiting->first(fn (VendorProductRequest $request): bool => $request->sizes->contains(fn (VendorProductRequestSize $size): bool => $size->barcode !== null && $key($size) === $code));
            if ($product?->status === ProductStatus::Active) {
                $errors->duplicate("sizes.{$index}.barcode", "We already have this barcode: {$product->name}.", $product);
            } elseif ($sent !== null) {
                $errors->add("sizes.{$index}.barcode", "You already asked for it in {$sent->displayNumber()}.");
            }
        }
    }
}
