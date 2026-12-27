<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/** Names of customers for records of other modules that only hold a customer id (KAN-443). */
interface FindsCustomers
{
    /**
     * @param  list<string>  $ids
     * @return array<string, CustomerSummary> customer id => customer; unknown ids are left out
     */
    public function byIds(array $ids): array;
}
