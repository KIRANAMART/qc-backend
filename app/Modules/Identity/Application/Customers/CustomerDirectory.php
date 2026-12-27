<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Customers;

use App\Modules\Identity\Contracts\CustomerSummary;
use App\Modules\Identity\Contracts\FindsCustomers;
use App\Modules\Identity\Domain\Models\Customer;

final class CustomerDirectory implements FindsCustomers
{
    public function byIds(array $ids): array
    {
        return Customer::query()->whereKey($ids)->get()->keyBy('id')->map(fn (Customer $customer): CustomerSummary => new CustomerSummary($customer->id, $customer->name, $customer->phone))->all();
    }
}
