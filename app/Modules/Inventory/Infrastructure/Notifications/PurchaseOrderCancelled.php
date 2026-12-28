<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class PurchaseOrderCancelled extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $number,
        public readonly string $company,
        public readonly string $contactName,
    ) {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject("Purchase order {$this->number} is cancelled")
            ->greeting("Hello {$this->contactName},")
            ->line("{$this->company} cancelled the purchase order {$this->number}. Please don't deliver it.");
    }
}
