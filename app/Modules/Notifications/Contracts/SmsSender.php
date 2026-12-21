<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Contracts;

/**
 * Sends one SMS (public contract of the Notifications module). Other modules depend on this
 * interface only; the provider (log now, a real SMS gateway later) is chosen in config/notifications.php.
 */
interface SmsSender
{
    /** @param  string  $phone  E.164, e.g. +919876543210 */
    public function send(string $phone, string $message): void;
}
