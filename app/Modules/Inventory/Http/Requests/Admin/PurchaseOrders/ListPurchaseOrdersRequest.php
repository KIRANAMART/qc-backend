<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Requests\Admin\PurchaseOrders;

use App\Modules\Inventory\Application\PurchaseOrders\OrderFilters;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderTab;
use App\Modules\Inventory\Http\Requests\InventoryRequest;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class ListPurchaseOrdersRequest extends InventoryRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // open = drafts and what is still to come (default) | to_approve | late | closed, also cancelled ones | all
            'tab' => ['sometimes', 'nullable', Rule::enum(PurchaseOrderTab::class)],
            // Default: all stores you look after.
            'store_id' => ['sometimes', 'nullable', 'ulid'],
            'supplier_id' => ['sometimes', 'nullable', 'ulid'],
            // A number like PO-000046, or part of the supplier, product or SKU.
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            // Only for the tabs closed and all. First and last day, Indian time. Default: the last 90 days, the longest too.
            'from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            // Default: 20.
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkDays($validator, self::maxDays(), self::maxDays())];
    }

    public function filters(): OrderFilters
    {
        return new OrderFilters(PurchaseOrderTab::tryFrom((string) $this->validated('tab')) ?? PurchaseOrderTab::Open, $this->id('store_id'), $this->id('supplier_id'),
            $this->text('search'), $this->days(self::maxDays()), $this->perPage());
    }

    private static function maxDays(): int
    {
        return (int) config('inventory.purchase_orders.max_days');
    }
}
