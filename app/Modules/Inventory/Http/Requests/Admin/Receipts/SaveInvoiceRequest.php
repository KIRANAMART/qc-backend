<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\Receipts;

use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Http\Requests\InventoryRequest;

final class SaveInvoiceRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'invoice_number' => ['required', 'string', 'max:40'],
            'invoice_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.IndianDay::today(), 'after:'.IndianDay::in(-366)],
            // With GST. Only compared with what came.
            'invoice_total_paise' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100000000000'],
        ];
    }

    public function number(): string
    {
        return (string) $this->text('invoice_number');
    }

    public function invoiceDate(): string
    {
        return (string) $this->validated('invoice_date');
    }

    public function totalPaise(): ?int
    {
        $total = $this->validated('invoice_total_paise');

        return $total === null ? null : (int) $total;
    }
}
