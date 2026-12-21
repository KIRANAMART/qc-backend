<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Auth;

use App\Modules\Identity\Application\CustomerAuth\AddCustomerPhone;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Http\Requests\Customer\Auth\AddPhoneRequest;
use App\Modules\Identity\Http\Resources\CustomerProfileResource;

/**
 * @tags Auth
 */
final class AddPhoneController
{
    /**
     * Add a verified mobile to the account.
     *
     * For email or Google accounts: send an OTP (otp/request), then this call with the code.
     * A number that has its own account: 409 PHONE_TAKEN (sign in with OTP on that number instead).
     */
    public function __invoke(AddPhoneRequest $request, AddCustomerPhone $addPhone): CustomerProfileResource
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        return new CustomerProfileResource($addPhone(
            $customer,
            $request->string('phone')->toString(),
            $request->string('code')->toString(),
        ));
    }
}
