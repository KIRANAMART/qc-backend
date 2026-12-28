<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Pdf;

use App\Modules\Inventory\Application\PurchaseOrders\DrawsPurchaseOrders;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use App\Modules\Inventory\Domain\Gstin;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrderLine;
use App\Modules\Stores\Contracts\Cities\FindsCities;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;
use App\Modules\Stores\Contracts\Stores\FindsStoreAddress;
use App\Support\Money\Rupees;
use Carbon\CarbonImmutable;

final class PurchaseOrderPdf implements DrawsPurchaseOrders
{
    private const LEFT = 40;

    private const RIGHT = 555;

    private const BOTTOM = 780;

    /** Right edges of the columns after the product. */
    private const COLUMNS = ['hsn' => 325, 'pieces' => 365, 'price' => 425, 'gst' => 460, 'amount' => 555];

    public function __construct(
        private readonly FindsDarkStores $stores,
        private readonly FindsStoreAddress $addresses,
        private readonly FindsCities $cities,
    ) {}

    public function pdf(PurchaseOrder $order): string
    {
        $page = new PdfPage;
        $y = $this->header($page, $order);
        $y = $this->tableHead($page, $y);
        foreach ($order->lines()->get() as $line) {
            $name = PdfPage::wrap("{$line->position}. {$line->product_name}", 215);
            if ($y + count($name) * 11 > self::BOTTOM) {
                $page->newPage();
                $page->text(self::LEFT, 40, $order->displayNumber().', continued', 9, true);
                $y = $this->tableHead($page, 60);
            }
            $y = $this->line($page, $line, $name, $y);
        }
        $this->sums($page, $order, $y);

        return $page->output($order->displayNumber());
    }

    private function header(PdfPage $page, PurchaseOrder $order): float
    {
        $page->text(self::LEFT, 50, (string) config('inventory.company.legal_name'), 14, true);
        $gstin = config('inventory.company.gstin');
        if (is_string($gstin)) {
            $page->text(self::LEFT, 65, "GSTIN {$gstin}");
        }
        $page->right(self::RIGHT, 50, 'Purchase order', 14, true);
        $page->right(self::RIGHT, 65, $order->displayNumber().($order->status === PurchaseOrderStatus::Draft ? ', DRAFT, not an order yet' : ''), 10, true);
        $page->right(self::RIGHT, 78, 'Date: '.$this->day(($order->sent_at ?? now())->timezone('Asia/Kolkata')->format('Y-m-d')));
        $page->right(self::RIGHT, 90, 'Deliver on: '.$this->day($order->expected_on), 9, true);
        $page->line(self::LEFT, 102, self::RIGHT);

        $supplier = $order->supplier;
        $address = $this->addresses->of($order->store_id);
        $from = [$supplier->legal_name ?? $supplier->name, $supplier->address, trim("{$supplier->city_name} {$supplier->pincode}"), $supplier->gstin === null ? null : "GSTIN {$supplier->gstin}", $supplier->contact_name];
        $to = [$this->stores->all()[$order->store_id]->label(), ...$address->lines, "{$address->contactName}, {$address->contactPhone}"];

        return max($this->block($page, self::LEFT, 'Supplier', $from), $this->block($page, 310, 'Deliver to', $to)) + 12;
    }

    /** @param  list<string|null>  $texts */
    private function block(PdfPage $page, float $x, string $title, array $texts): float
    {
        $page->text($x, 118, $title, 8);
        $y = 131;
        foreach (array_filter($texts) as $i => $text) {
            foreach (PdfPage::wrap($text, 240) as $line) {
                $page->text($x, $y, $line, 9, $i === 0);
                $y += 12;
            }
        }

        return $y;
    }

    private function tableHead(PdfPage $page, float $y): float
    {
        $page->line(self::LEFT, $y - 11, self::RIGHT);
        $page->text(self::LEFT, $y, 'Product', 8, true);
        foreach (['hsn' => 'HSN', 'pieces' => 'Pieces', 'price' => 'Price', 'gst' => 'GST', 'amount' => 'Amount without GST'] as $column => $title) {
            $page->right(self::COLUMNS[$column], $y, $title, 8, true);
        }
        $page->line(self::LEFT, $y + 5, self::RIGHT);

        return $y + 18;
    }

    /** @param  non-empty-list<string>  $name */
    private function line(PdfPage $page, PurchaseOrderLine $line, array $name, float $y): float
    {
        foreach (['hsn' => (string) $line->hsn_code, 'pieces' => number_format($line->pieces), 'price' => $this->money($line->price_paise),
            'gst' => ($line->gst_bps / 100).'%', 'amount' => $this->money($line->goods_paise)] as $column => $text) {
            $page->right(self::COLUMNS[$column], $y, $text);
        }
        foreach ($name as $text) {
            $page->text(self::LEFT, $y, $text);
            $y += 11;
        }

        return $y + 4;
    }

    private function sums(PdfPage $page, PurchaseOrder $order, float $y): void
    {
        if ($y + 130 > self::BOTTOM) {
            $page->newPage();
            $y = 50;
        }
        $page->line(self::LEFT, $y - 6, self::RIGHT);
        $rows = [['Without GST', $order->goods_paise], ...$this->taxes($order), ['Total', $order->totalPaise()]];
        foreach ($rows as $i => [$title, $paise]) {
            $bold = $i === array_key_last($rows);
            $page->right(460, $y + 8, $title, 9, $bold);
            $page->right(self::RIGHT, $y + 8, ($bold ? 'Rs ' : '').$this->money($paise), 9, $bold);
            $y += 13;
        }
        $y += 20;
        $days = $order->supplier->payment_days;
        $texts = [
            $days === 0 ? 'Payment: on delivery.' : "Payment: {$days} days after the delivery.", $order->note,
            'Please write the batch number and the best before date of every product on your invoice, and our order number '.$order->displayNumber().'.',
        ];
        foreach (array_filter($texts) as $text) {
            foreach (PdfPage::wrap($text, self::RIGHT - self::LEFT) as $line) {
                $page->text(self::LEFT, $y, $line);
                $y += 12;
            }
        }
    }

    /** @return list<array{0: string, 1: int}> CGST and SGST inside one state, else IGST */
    private function taxes(PurchaseOrder $order): array
    {
        $gstin = $order->supplier->gstin;
        if ($gstin === null) {
            return [];
        }
        if (Gstin::stateCode($gstin) !== $this->cities->byIds([$order->city_id])[$order->city_id]->gstStateCode) {
            return [['IGST', $order->gst_paise]];
        }
        $half = intdiv($order->gst_paise, 2);

        return [['CGST', $order->gst_paise - $half], ['SGST', $half]];
    }

    private function money(int $paise): string
    {
        return substr(Rupees::text($paise), strlen('₹'));
    }

    private function day(string $day): string
    {
        return CarbonImmutable::parse($day)->format('j M Y');
    }
}
