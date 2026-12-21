<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Auth;

use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Http\Resources\CustomerProfileResource;
use Illuminate\Http\Request;

/**
 * @tags Auth
 */
final class ShowCurrentCustomerController
{
    /**
     * The signed-in customer.
     */
    public function __invoke(Request $request): CustomerProfileResource
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        return new CustomerProfileResource($customer);
    }
}
