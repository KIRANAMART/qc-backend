<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

use App\Http\Api\ProblemException;
use App\Modules\Catalog\Application\Products\PreviewProduct;
use App\Modules\Catalog\Application\Products\ProductData;
use App\Modules\Catalog\Application\Products\ProductGap;
use App\Modules\Catalog\Application\Products\ProductGaps;
use App\Modules\Catalog\Application\Products\ProductRules;
use App\Modules\Catalog\Application\Products\SavedProductData;
use App\Modules\Catalog\Domain\Enums\ImportAction;
use App\Modules\Catalog\Domain\Enums\ProductStatus;
use App\Modules\Catalog\Domain\Models\Product;

/**
 * Turns the lines of one product into the product form and checks it like the form, without saving. The check shows the
 * plan to staff; the import makes it again and saves it.
 */
final class PlanImportProduct
{
    public function __construct(
        private readonly ReadsProductForm $reader,
        private readonly ProductRules $rules,
        private readonly ProductGaps $gaps,
    ) {}

    /**
     * @param  list<array{line: int, cells: array<string, string>}>  $rows
     * @param  string|null  $productId  null = a new product
     */
    public function __invoke(array $rows, ?string $productId, ImportCatalog $catalog): ImportPlan
    {
        $product = $productId === null ? null : Product::query()->with(['brand', 'taxClass', 'variants', 'answers', 'images.image'])->find($productId);
        $action = $productId === null ? ImportAction::Create : ImportAction::Change;
        $lines = new ProductLines($rows, $catalog, $product);
        if ($productId !== null && $product === null) {
            $lines->problem($rows[0]['line'], 'product_number', 'This product was deleted.');

            return new ImportPlan($action, null, null, $lines->problems());
        }

        $before = $product === null ? null : SavedProductData::of($product, $catalog->context);
        $form = $before === null ? new DraftForm : DraftForm::of($before);
        $changed = $lines->writeInto($form);
        if ($lines->problems() !== [] || ($product !== null && $changed === [])) {
            return new ImportPlan($action, null, $product, $lines->problems());
        }

        try {
            $data = $this->reader->read($form->body());
            $this->rules->check($data, $catalog->context, $product);
        } catch (ProblemException $e) {
            $lines->formProblems($e);

            return new ImportPlan($action, null, $product, $lines->problems());
        }

        $missing = $data->status === ProductStatus::Active ? $this->gaps->of(PreviewProduct::of($data, $catalog->context), $catalog->context) : [];
        if ($missing !== [] && $product !== null) {
            foreach ($missing as $gap) {
                $lines->fieldProblem($gap->field, $gap->message);
            }

            return new ImportPlan($action, null, $product, $lines->problems());
        }

        return new ImportPlan(
            $action,
            // A new product with gaps comes in as a draft, so the work in the file is not lost.
            $missing === [] ? $data : $data->with(['status' => ProductStatus::Draft]),
            $product,
            [],
            $changed,
            array_values(array_unique(array_map(fn (ProductGap $gap): string => $gap->message, $missing))),
            $before === null ? 0 : self::lowerMrps($before, $data),
        );
    }

    private static function lowerMrps(ProductData $before, ProductData $after): int
    {
        $mrps = [];
        foreach ($before->packSizes as $packSize) {
            $mrps[(string) $packSize->id] = $packSize->mrpPaise;
        }
        $lower = 0;
        foreach ($after->packSizes as $packSize) {
            $was = $mrps[(string) $packSize->id] ?? null;
            $lower += $was !== null && $packSize->mrpPaise !== null && $packSize->mrpPaise < $was ? 1 : 0;
        }

        return $lower;
    }
}
