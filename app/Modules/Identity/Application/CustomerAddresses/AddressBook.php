<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAddresses;

use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Domain\Models\CustomerAddress;
use Closure;
use Illuminate\Support\Facades\DB;

/** What the write actions share: one change at a time per customer, and exactly one default. */
final class AddressBook
{
    public const MAX_ADDRESSES = 10;

    /**
     * Runs the change in a transaction that holds the customer row, so the limit and the default stay
     * right when two devices save at once.
     *
     * @template T
     *
     * @param  Closure(): T  $change
     * @return T
     */
    public function change(string $customerId, Closure $change): mixed
    {
        return DB::transaction(function () use ($customerId, $change): mixed {
            Customer::query()->whereKey($customerId)->lockForUpdate()->firstOrFail();

            return $change();
        });
    }

    /** Call inside change(). */
    public function setDefault(CustomerAddress $address): void
    {
        // The old default goes first: the unique index allows only one at any moment.
        CustomerAddress::query()->ownedBy($address->customer_id)->where('is_default', true)
            ->whereKeyNot($address->id)->update(['is_default' => false]);
        $address->forceFill(['is_default' => true])->save();
    }
}
