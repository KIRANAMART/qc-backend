<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Modules\Catalog\Application\Products\AnswerData;
use App\Modules\Catalog\Application\Products\PackSizeData;
use App\Modules\Catalog\Application\Products\ProductContext;
use App\Modules\Catalog\Application\Products\ProductData;
use App\Modules\Catalog\Application\Products\ProductImageData;
use App\Modules\Catalog\Domain\Models\Attribute;

/** The product form while the cells of a file are written into it. Empty for a new product, else filled with the saved one. */
final class DraftForm
{
    /** @var array<string, mixed> fields of the form, without the lists below */
    public array $fields = ['name' => null, 'brand_id' => null, 'unbranded' => false, 'category_id' => null, 'tax_class_id' => null,
        'description' => null, 'sold_as' => 'packed', 'status' => 'active', 'no_prescription_needed' => false];

    /** @var array<string, string|null> */
    public array $label = [];

    /** @var array<string, string|int|float|bool|null> attribute id => value */
    public array $answers = [];

    /** @var list<array<string, mixed>> with answers as above */
    public array $packSizes = [];

    /** @var list<array{image_id: string, pack_size_index: int|null}> */
    public array $images = [];

    public static function of(ProductData $data): self
    {
        $form = new self;
        $form->fields = [
            'name' => $data->name, 'brand_id' => $data->brandId, 'unbranded' => $data->unbranded, 'category_id' => $data->categoryId, 'tax_class_id' => $data->taxClassId,
            'description' => $data->description, 'sold_as' => $data->soldAs->value, 'status' => $data->status->value, 'no_prescription_needed' => $data->noPrescriptionNeeded,
        ];
        $form->label = [
            'role' => $data->label->role?->value, 'maker' => $data->label->maker, 'care' => $data->label->care, 'importer' => $data->label->importer,
            'fssai' => $data->label->fssai, 'ingredients' => $data->label->ingredients, 'nutrition' => $data->label->nutrition,
        ];
        $form->answers = self::map($data->answers);
        $form->packSizes = array_map(fn (PackSizeData $packSize): array => [
            'id' => $packSize->id, 'size' => $packSize->size, 'unit' => $packSize->unit->value, 'mrp_paise' => $packSize->mrpPaise, 'sku' => $packSize->sku,
            'barcode' => $packSize->barcode, 'status' => $packSize->status->value, 'answers' => self::map($packSize->answers),
        ], $data->packSizes);
        $form->images = array_map(fn (ProductImageData $image): array => ['image_id' => $image->imageId, 'pack_size_index' => $image->packSizeIndex], $data->images);

        return $form;
    }

    /** @return int its place */
    public function addPackSize(): int
    {
        $this->packSizes[] = ['id' => null, 'size' => null, 'unit' => null, 'mrp_paise' => null, 'sku' => null, 'barcode' => null, 'status' => 'active', 'answers' => []];

        return count($this->packSizes) - 1;
    }

    /**
     * Images keep the pack size they were shown for.
     *
     * @param  list<string>  $ids
     */
    public function useImages(array $ids): void
    {
        $shownFor = array_column($this->images, 'pack_size_index', 'image_id');
        $this->images = array_map(fn (string $id): array => ['image_id' => $id, 'pack_size_index' => $shownFor[$id] ?? null], $ids);
    }

    /** The product moved to another category: old answers it no longer asks would be refused. They stay saved. */
    public function dropAnswersNotAskedIn(string $categoryId, ProductContext $context): void
    {
        $asked = array_flip(array_map(fn (Attribute $attribute): string => $attribute->id, $context->askedIn($categoryId)));
        $this->answers = array_intersect_key($this->answers, $asked);
        foreach ($this->packSizes as $index => $packSize) {
            $this->packSizes[$index]['answers'] = array_intersect_key($packSize['answers'], $asked);
        }
    }

    /** @return list<mixed> everything in it, to see if a cell changed something */
    public function state(): array
    {
        return [$this->fields, $this->label, $this->answers, $this->packSizes, $this->images];
    }

    /** @return array<string, mixed> body of POST /admin/v1/catalog/products */
    public function body(): array
    {
        return [
            ...$this->fields,
            // Loose items have none.
            'label' => array_filter($this->label, fn (?string $value): bool => $value !== null),
            'attributes' => self::rows($this->answers),
            'pack_sizes' => array_map(function (array $packSize): array {
                $answers = $packSize['answers'];
                unset($packSize['answers']);

                return [...$packSize, 'attributes' => self::rows($answers)];
            }, $this->packSizes),
            'images' => $this->images,
        ];
    }

    /**
     * @param  list<AnswerData>  $answers
     * @return array<string, string|int|float|bool|null>
     */
    private static function map(array $answers): array
    {
        $map = [];
        foreach ($answers as $answer) {
            $map[$answer->attributeId] = $answer->value;
        }

        return $map;
    }

    /**
     * @param  array<string, string|int|float|bool|null>  $answers
     * @return list<array{attribute_id: string, value: string|int|float|bool}>
     */
    private static function rows(array $answers): array
    {
        $rows = [];
        foreach ($answers as $id => $value) {
            if ($value !== null) {
                $rows[] = ['attribute_id' => (string) $id, 'value' => $value];
            }
        }

        return $rows;
    }
}
