<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Contracts\Auth\Factory;

/** The vendor user behind the bearer token of the current request. */
final class SignedInVendorUser implements CurrentVendorUser
{
    public function __construct(private readonly Factory $auth) {}

    public function id(): ?string
    {
        return $this->user()?->id;
    }

    public function name(): ?string
    {
        return $this->user()?->name;
    }

    public function vendorId(): ?string
    {
        return $this->user()?->vendor_id;
    }

    public function can(string $permission): bool
    {
        return $this->user()?->role->can($permission) ?? false;
    }

    private function user(): ?VendorUser
    {
        $user = $this->auth->guard('vendor')->user();

        return $user instanceof VendorUser ? $user : null;
    }
}
