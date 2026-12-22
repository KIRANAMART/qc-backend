<?php

declare(strict_types=1);

namespace App\Modules\Partners\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email about a decision on a vendor application, next to the SMS. The texts are in TellApplicant. */
final class VendorApplicationMail extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  list<string>  $lines */
    public function __construct(
        public readonly string $subject,
        public readonly array $lines,
        public readonly string $button,
        public readonly string $url,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->subject)->lines($this->lines)->action($this->button, $this->url);
    }
}
