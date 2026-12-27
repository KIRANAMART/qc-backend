<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Brands;

use App\Modules\Catalog\Application\Media\CheckPickedImage;
use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Enums\ImagePurpose;
use App\Modules\Catalog\Domain\Models\Brand;

/** POST /admin/v1/catalog/brands */
final class CreateBrand
{
    public function __construct(
        private readonly CatalogTransaction $transaction,
        private readonly UniqueBrand $unique,
        private readonly CheckPickedImage $image,
        private readonly RegisterBrand $register,
        private readonly SaveRecord $record,
        private readonly BrandAudit $audit,
    ) {}

    public function __invoke(BrandData $data): Brand
    {
        return $this->transaction->run(function () use ($data): Brand {
            $this->unique->check($data->name);
            ($this->image)($data->imageId, null, ImagePurpose::Brand);

            $brand = new Brand($data->toArray());
            $this->register->mark($brand, $data->registered);
            $this->record->save($brand);
            $this->audit->record('brand.created', $brand, after: BrandAudit::snapshot($brand));

            return $brand;
        });
    }
}
