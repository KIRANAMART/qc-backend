<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Vendor\Auth;

use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Identity\Http\Resources\VendorProfileResource;
use Illuminate\Http\Request;

/**
 * @tags Auth
 */
final class ShowCurrentVendorUserController
{
    /**
     * Current vendor user.
     *
     * Profile, role, permissions and vendor of the signed-in user.
     */
    public function __invoke(Request $request): VendorProfileResource
    {
        /** @var VendorUser $user */
        $user = $request->user('vendor');

        return new VendorProfileResource($user);
    }
}
