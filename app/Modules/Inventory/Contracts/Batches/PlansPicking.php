<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Batches;

/**
 * First expired, first out: which batches the packer takes, for orders (KAN-86, KAN-503). Only a hint: ChangeStock takes the
 * pieces out in the same order when the order is packed.
 */
interface PlansPicking
{
    /**
     * @param  array<string, int>  $pieces  pack size id => pieces
     * @return array<string, list<PickBatch>> pack size id => batches to take, together at most so many pieces; none for sale = empty list
     */
    public function of(string $storeId, array $pieces): array;
}
