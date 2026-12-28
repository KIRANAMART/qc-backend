<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\FindsSupplyFacts;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\GoodsReceiptLine;

/** GET /admin/v1/inventory/goods-receipts/{goods_receipt} */
final class ShowReceipt
{
    public function __construct(
        private readonly DescribeReceipts $describe,
        private readonly FindsPackSizes $packSizes,
        private readonly FindsSupplyFacts $facts,
    ) {}

    public function __invoke(GoodsReceipt $receipt): ReceiptDetail
    {
        return new ReceiptDetail($this->describe->many([$receipt])[0], $this->lines(array_values($receipt->lines()->with('orderLine')->get()->all())));
    }

    /**
     * @param  list<GoodsReceiptLine>  $lines
     * @return list<ReceiptLineView>
     */
    public function lines(array $lines): array
    {
        $ids = array_map(fn (GoodsReceiptLine $line): string => $line->pack_size_id, $lines);
        [$packSizes, $pictures, $facts] = [$this->packSizes->byIds($ids), $this->packSizes->pictures($ids), $this->facts->of($ids)];

        return array_map(fn (GoodsReceiptLine $line): ReceiptLineView => new ReceiptLineView($line, $packSizes[$line->pack_size_id] ?? null, $pictures[$line->pack_size_id] ?? null, $facts[$line->pack_size_id] ?? null), $lines);
    }
}
