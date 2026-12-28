<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders;

use App\Modules\Inventory\Application\PurchaseOrders\OrderForm;
use App\Modules\Inventory\Application\PurchaseOrders\OrderLineInput;
use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Http\Requests\InventoryRequest;

/** The fields of a new and of a changed purchase order. */
abstract class PurchaseOrderRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'ulid'],
            // Default: today and the days the supplier needs. Up to 60 days from today.
            'expected_on' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:'.IndianDay::today(), 'before_or_equal:'.IndianDay::in((int) config('inventory.purchase_orders.max_days_ahead'))],
            // The supplier reads it.
            'note' => ['sometimes', 'nullable', 'string', 'max:300'],
            // A draft may have none yet. Each pack size once.
            'lines' => ['present', 'list', 'max:'.config('inventory.purchase_orders.max_lines')],
            'lines.*.pack_size_id' => ['required', 'ulid', 'distinct:ignore_case'],
            'lines.*.pieces' => ['required', 'integer', 'min:1', 'max:'.config('inventory.purchase_orders.max_pieces')],
            // Of one piece, without GST. With GST it can't be above the MRP.
            'lines.*.price_paise' => ['required', 'integer', 'min:1', 'max:100000000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['lines.*.pack_size_id.distinct' => 'This product is on the order already.', 'lines.*.price_paise.required' => 'Type in the price of one piece without GST.'];
    }

    public function form(): OrderForm
    {
        return new OrderForm((string) $this->id('supplier_id'), $this->text('expected_on'), $this->text('note'), array_map(
            fn (array $line): OrderLineInput => new OrderLineInput(strtolower((string) $line['pack_size_id']), (int) $line['pieces'], (int) $line['price_paise']), array_values((array) $this->validated('lines'))));
    }
}
