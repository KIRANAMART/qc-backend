<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Domain\Enums\ReceiptStatus;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** PUT .../goods-receipts/{goods_receipt}/invoice. An invoice of a supplier comes in once. */
final class SaveInvoice
{
    public function __construct(private readonly LockReceipt $receipts) {}

    public function __invoke(string $id, string $number, string $date, ?int $totalPaise): GoodsReceipt
    {
        $save = fn (): GoodsReceipt => DB::transaction(function () use ($id, $number, $date, $totalPaise): GoodsReceipt {
            $receipt = $this->receipts->counting($id);
            $other = GoodsReceipt::query()->where('supplier_id', $receipt->supplier_id)->whereRaw('lower(invoice_number) = ?', [mb_strtolower($number)])
                ->where('status', '<>', ReceiptStatus::ThrownAway)->whereKeyNot($receipt->id)->first();
            if ($other !== null) {
                throw PurchaseException::invoiceExists($other);
            }
            $receipt->update(['invoice_number' => $number, 'invoice_date' => $date, 'invoice_total_paise' => $totalPaise]);

            return $receipt;
        });
        try {
            return $save();
        } catch (UniqueConstraintViolationException) {
            // Somebody typed the same one at the same moment: now it is found.
            return $save();
        }
    }
}
