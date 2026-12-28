<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Suppliers;

use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Domain\Models\Supplier;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;

/** A GSTIN belongs to one supplier. The answer names the one that has it. */
final class GstinIsFree
{
    /**
     * @template T
     *
     * @param  Closure(): T  $save
     * @return T
     */
    public function guard(SupplierForm $form, ?string $ownId, Closure $save): mixed
    {
        $this->check($form, $ownId);
        try {
            return $save();
        } catch (UniqueConstraintViolationException $exception) {
            // Two people at the same moment.
            $this->check($form, $ownId);
            throw $exception;
        }
    }

    private function check(SupplierForm $form, ?string $ownId): void
    {
        $gstin = $form->fields['gstin'];
        $other = $gstin === null ? null : Supplier::query()->where('gstin', $gstin)->when($ownId !== null, fn ($query) => $query->whereKeyNot($ownId))->first();
        if ($other !== null) {
            throw PurchaseException::supplierExists($other);
        }
    }
}
