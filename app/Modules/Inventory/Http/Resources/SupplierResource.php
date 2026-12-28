<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Suppliers\SupplierView;
use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Stores\Contracts\Cities\CitySummary;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Who we buy our own goods from.
 *
 * @property SupplierView $resource
 */
final class SupplierResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $supplier = $this->resource->supplier;

        return [
            'id' => $supplier->id,
            /** @var string SU-000001 */
            'number' => $supplier->displayNumber(),
            'name' => $supplier->name,
            'legal_name' => $supplier->legal_name,
            // Null = not registered, no GST on its orders.
            'gstin' => $supplier->gstin,
            /** @var list<'food'|'medicines'|'other'> */
            'sells' => $supplier->sells,
            /** @var array{number: string, until: string, state: 'valid'|'ends_soon'|'ended'}|null */
            'fssai' => self::licence($supplier->fssai_number, $supplier->fssai_until),
            /** @var array{number: string, until: string, state: 'valid'|'ends_soon'|'ended'}|null Ended is only a warning, orders can still be sent. */
            'drug_licence' => self::licence($supplier->drug_licence_number, $supplier->drug_licence_until),
            'contact_name' => $supplier->contact_name,
            'phone' => $supplier->phone,
            'email' => $supplier->email,
            'address' => $supplier->address,
            'city_name' => $supplier->city_name,
            'pincode' => $supplier->pincode,
            'payment_days' => $supplier->payment_days,
            'lead_days' => $supplier->lead_days,
            'min_order_paise' => $supplier->min_order_paise,
            /** @var list<array{id: string, name: string}> Where it delivers. */
            'cities' => array_map(fn (CitySummary $city): array => ['id' => $city->id, 'name' => $city->name], $this->resource->cities),
            // False = switched off: no new order can be sent.
            'active' => $supplier->active,
            // Sent, and not everything is here. Only your stores.
            'open_orders' => $this->resource->openOrders,
            // Goods of the last 90 days with GST. Only your stores.
            'bought_paise' => $this->resource->boughtPaise,
            // Send it back when you change something.
            'version' => $supplier->version,
            'updated_by_name' => $supplier->updated_by_name,
            'updated_at' => $supplier->updated_at->toIso8601String(),
        ];
    }

    /** @return array{number: string, until: string, state: 'valid'|'ends_soon'|'ended'}|null */
    private static function licence(?string $number, ?string $until): ?array
    {
        return $number === null || $until === null ? null : ['number' => $number, 'until' => $until, 'state' => match (true) {
            $until < IndianDay::today() => 'ended',
            $until <= IndianDay::in((int) config('inventory.suppliers.licence_soon_days')) => 'ends_soon',
            default => 'valid',
        }];
    }
}
