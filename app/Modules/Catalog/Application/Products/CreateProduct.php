<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Application\Shared\SaveRecord;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/catalog/products: product, pack sizes, answers and images in one go, all or nothing. */
final class CreateProduct
{
    public function __construct(
        private readonly ProductTransaction $transaction,
        private readonly LoadProductContext $context,
        private readonly ProductRules $rules,
        private readonly RequireReady $ready,
        private readonly WriteProduct $write,
        private readonly SaveProductParts $parts,
        private readonly SaveRecord $record,
        private readonly CurrentStaffMember $staff,
        private readonly ProductAudit $audit,
        private readonly RecordProductChange $events,
    ) {}

    public function __invoke(ProductData $data): Product
    {
        return $this->transaction->run(function () use ($data): Product {
            $context = ($this->context)();
            $this->rules->check($data, $context);

            $product = new Product;
            $this->write->fill($product, $data);
            $product->number = (int) DB::scalar("select nextval('catalog.product_number')");
            $product->created_by_name = $this->staff->name();
            $this->record->save($product);
            ($this->parts)($product, $data, $context);
            $this->ready->checkForm($product, $context);

            $this->audit->record('product.created', $product, after: ProductAudit::snapshot($product, $context));
            $this->events->created($product);

            return $product;
        });
    }
}
