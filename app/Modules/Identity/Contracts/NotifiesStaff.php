<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

use Illuminate\Notifications\Notification;

/** Sends a notification to one staff member, for modules that only know the id (KAN-407). */
interface NotifiesStaff
{
    /** Does nothing when the account is not active. */
    public function send(string $staffId, Notification $notification): void;
}
