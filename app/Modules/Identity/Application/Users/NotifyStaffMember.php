<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Users;

use App\Modules\Identity\Contracts\NotifiesStaff;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Notifications\Notification;

final class NotifyStaffMember implements NotifiesStaff
{
    public function send(string $staffId, Notification $notification): void
    {
        $user = StaffUser::query()->find($staffId);
        if ($user?->isActive() === true) {
            $user->notify($notification);
        }
    }
}
