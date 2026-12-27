<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Brands;

use App\Modules\Catalog\Application\Media\CheckPickedImage;
use App\Modules\Catalog\Application\PackSizes\TellPackSizeFollowers;
use App\Modules\Catalog\Application\Search\IndexProductsOf;
use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Enums\ImagePurpose;
use App\Modules\Catalog\Domain\Models\Brand;

/** PATCH /admin/v1/catalog/brands/{id}: every field of the edit form. */
final class UpdateBrand
{
    public function __construct(
        private readonly CatalogTransaction $transaction,
        private readonly UniqueBrand $unique,
        private readonly CheckPickedImage $image,
        private readonly RegisterBrand $register,
        private readonly SaveRecord $record,
        private readonly BrandAudit $audit,
        private readonly IndexProductsOf $index,
        private readonly TellPackSizeFollowers $followers,
    ) {}

    /** @param  int  $version  the version the editor loaded */
    public function __invoke(Brand $brand, BrandData $data, int $version): Brand
    {
        return $this->transaction->run(function () use ($brand, $data, $version): Brand {
            $brand = Brand::query()->findOrFail($brand->id);

            if ($brand->version !== $version) {
                throw CatalogException::changedByOthers('brand', $brand);
            }

            $this->unique->check($data->name, $brand->id);
            ($this->image)($data->imageId, $brand->image_id, ImagePurpose::Brand);

            $before = BrandAudit::snapshot($brand);
            $brand->fill($data->toArray());
            $this->register->mark($brand, $data->registered);
            $after = BrandAudit::snapshot($brand);

            if ($after !== $before) {
                $this->record->save($brand);
                $this->audit->record('brand.updated', $brand, $before, $after);
                if ($brand->wasChanged('name')) {
                    $this->index->brand($brand->id);
                }
                if ($brand->wasChanged(['price_rule', 'max_discount_percent'])) {
                    $this->followers->changedBrand($brand->id);
                }
            }

            return $brand;
        });
    }
}
