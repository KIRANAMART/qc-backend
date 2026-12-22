<?php

declare(strict_types=1);

namespace App\Modules\Partners\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email to a vendor owner about a decision of our staff, next to the SMS. The texts are in TellVendorOwner. */
final class VendorNoticeMail extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  list<string>  $lines */
    public function __construct(
        public readonly string $subject,
        public readonly array $lines,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->subject)->lines($this->lines);
    }
}
