<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

use App\Modules\Identity\Contracts\EndsVendorSessions;
use App\Modules\Identity\Domain\Models\VendorSession;
use App\Modules\Identity\Domain\Models\VendorUser;

final class EndVendorSessions implements EndsVendorSessions
{
    public function endAll(string $vendorId): void
    {
        VendorSession::query()
            ->whereIn('vendor_user_id', VendorUser::query()->select('id')->where('vendor_id', $vendorId))
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'revoke_reason' => VendorSession::REVOKED_VENDOR_SUSPENDED]);
    }
}
