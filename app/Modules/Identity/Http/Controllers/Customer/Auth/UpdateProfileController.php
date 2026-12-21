<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Auth;

use App\Modules\Identity\Application\CustomerAuth\UpdateCustomerProfile;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Http\Requests\Customer\Auth\UpdateProfileRequest;
use App\Modules\Identity\Http\Resources\CustomerProfileResource;

/**
 * @tags Auth
 */
final class UpdateProfileController
{
    /**
     * Complete or edit the profile.
     *
     * Name required, email optional. A new email gets a confirm link.
     */
    public function __invoke(UpdateProfileRequest $request, UpdateCustomerProfile $update): CustomerProfileResource
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        return new CustomerProfileResource($update(
            $customer,
            $request->string('name')->toString(),
            $request->filled('email') ? $request->string('email')->toString() : null,
        ));
    }
}
