<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Brands;

use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Models\Brand;

/** PATCH /admin/v1/catalog/brands/{id}: every field of the edit form. */
final class UpdateBrand
{
    public function __construct(
        private readonly CatalogTransaction $transaction,
        private readonly UniqueBrand $unique,
        private readonly RegisterBrand $register,
        private readonly SaveRecord $record,
        private readonly BrandAudit $audit,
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

            $before = BrandAudit::snapshot($brand);
            $brand->fill($data->toArray());
            $this->register->mark($brand, $data->registered);
            $after = BrandAudit::snapshot($brand);

            if ($after !== $before) {
                $this->record->save($brand);
                $this->audit->record('brand.updated', $brand, $before, $after);
            }

            return $brand;
        });
    }
}
