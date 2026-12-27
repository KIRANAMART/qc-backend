<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Brands;

use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Catalog\Application\Shared\CatalogException;
use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Models\Brand;

/** DELETE /admin/v1/catalog/brands/{id}: only without products, and only softly. Its name is free again. */
final class DeleteBrand
{
    public function __construct(
        private readonly CatalogTransaction $transaction,
        private readonly CountsProducts $products,
        private readonly SaveRecord $record,
        private readonly BrandAudit $audit,
    ) {}

    public function __invoke(Brand $brand): void
    {
        $this->transaction->run(function () use ($brand): void {
            $brand = Brand::query()->findOrFail($brand->id);
            $products = $this->products->forBrands([$brand->id])[$brand->id] ?? 0;

            if ($products > 0) {
                throw CatalogException::inUse('brand', $brand->name, $products);
            }

            $this->record->delete($brand);
            $this->audit->record('brand.deleted', $brand, before: BrandAudit::snapshot($brand));
        });
    }
}
