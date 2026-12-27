<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Domain\Enums\AttributeOwner;
use App\Modules\Catalog\Domain\Enums\SoldAs;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;

/** SKU, barcode and size are unique, and a saved pack size stays. */
final class PackSizeRules
{
    public function __construct(private readonly AnswerRules $answers) {}

    public function check(ProductData $data, ProductContext $context, ?Product $saved, ProductErrors $errors): void
    {
        $asked = $context->askedIn($data->categoryId, AttributeOwner::PackSize);
        foreach ($data->packSizes as $index => $packSize) {
            $this->answers->check($packSize->answers, $asked, "pack_sizes.{$index}.attributes", $errors);
            if ($data->soldAs === SoldAs::Loose && $packSize->barcode !== null) {
                $errors->add("pack_sizes.{$index}.barcode", 'Loose items have no barcode.');
            }
        }

        $this->checkSaved($data, $saved, $errors);
        $this->checkSizes($data, $errors);
        $this->checkCodes($data, $saved, $errors, 'sku', fn (PackSizeData $packSize): ?string => $packSize->sku);
        $this->checkCodes($data, $saved, $errors, 'barcode', fn (PackSizeData $packSize): ?string => $packSize->barcode === null ? null : self::barcodeKey($packSize->barcode));
    }

    private function checkSaved(ProductData $data, ?Product $saved, ProductErrors $errors): void
    {
        $before = $saved === null ? collect() : $saved->variants->keyBy('id');
        $sent = array_filter(array_map(fn (PackSizeData $packSize): ?string => $packSize->id, $data->packSizes));

        if (count($sent) !== count(array_unique($sent)) || array_diff($sent, $before->keys()->all()) !== []) {
            $errors->add('pack_sizes', 'A pack size does not belong to this product. Reload it and try again.');
        } elseif (count($sent) < $before->count()) {
            $errors->add('pack_sizes', 'A saved pack size can\'t be removed. Hide it instead.');
        }

        foreach ($data->packSizes as $index => $packSize) {
            $sku = $before->get($packSize->id ?? '')?->sku;
            if ($sku !== null && $packSize->sku !== null && $packSize->sku !== $sku) {
                $errors->add("pack_sizes.{$index}.sku", 'The SKU can\'t change, shelf labels use it.');
            }
        }
    }

    /** 0.5 l is the same as 500 ml, unless another answer (like flavour) differs. */
    private function checkSizes(ProductData $data, ProductErrors $errors): void
    {
        $seen = [];
        foreach ($data->packSizes as $index => $packSize) {
            $answers = [];
            foreach ($packSize->answers as $answer) {
                if ($answer->value !== null) {
                    $answers[$answer->attributeId] = is_string($answer->value) ? mb_strtolower($answer->value) : $answer->value;
                }
            }
            ksort($answers);
            $key = $packSize->unit->amount($packSize->size).json_encode($answers);

            if (isset($seen[$key])) {
                $errors->add("pack_sizes.{$index}.size", "Same as {$seen[$key]}.");
            }
            $seen[$key] ??= $packSize->label();
        }
    }

    /**
     * @param  'sku'|'barcode'  $column
     * @param  callable(PackSizeData): ?string  $code
     */
    private function checkCodes(ProductData $data, ?Product $saved, ProductErrors $errors, string $column, callable $code): void
    {
        $codes = array_filter(array_map($code, $data->packSizes), fn (?string $value): bool => $value !== null);
        if ($codes === []) {
            return;
        }

        $sql = $column === 'barcode' ? "lpad(barcode, 14, '0')" : 'sku';
        $taken = ProductVariant::query()
            ->whereIn(ProductVariant::query()->raw($sql), array_values(array_unique($codes)))
            ->when($saved !== null, fn (Builder $query) => $query->where('product_id', '<>', $saved?->id))
            ->get()->keyBy(fn (ProductVariant $variant): string => $column === 'barcode' ? self::barcodeKey((string) $variant->barcode) : $variant->sku);
        $products = Product::query()->findMany($taken->pluck('product_id'))->keyBy('id');

        $seen = [];
        foreach ($codes as $index => $value) {
            $other = $taken->get($value);
            $product = $products->get($other->product_id ?? '');
            if ($other !== null && $product !== null) {
                $errors->duplicate("pack_sizes.{$index}.{$column}", "Used by {$product->name}, {$other->label()}.", $product);
            } elseif (isset($seen[$value])) {
                $errors->add("pack_sizes.{$index}.{$column}", "Already used by {$seen[$value]} above.");
            }
            $seen[$value] ??= $data->packSizes[$index]->label();
        }
    }

    /** All kinds of barcode numbers have the same 14 digit form. */
    public static function barcodeKey(string $barcode): string
    {
        return str_pad($barcode, 14, '0', STR_PAD_LEFT);
    }
}
