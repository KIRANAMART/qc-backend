<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Notifications;

use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The order for the supplier, with the PDF. Not queued: the order counts as sent only when the mail service took it. */
final class PurchaseOrderSent extends Notification
{
    public function __construct(
        public readonly string $number,
        public readonly string $company,
        public readonly string $contactName,
        public readonly string $storeName,
        public readonly string $expectedOn,
        public readonly string $sentByName,
        public readonly string $pdf,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject("Purchase order {$this->number} from {$this->company}")
            ->greeting("Hello {$this->contactName},")
            ->line("Our order {$this->number} is attached. Please deliver it to {$this->storeName} on ".CarbonImmutable::parse($this->expectedOn)->format('l, j F Y').'.')
            ->line('Please write the batch number and the best before date of every product on your invoice.')
            ->line("Sent by {$this->sentByName}.")
            ->attachData($this->pdf, "{$this->number}.pdf", ['mime' => 'application/pdf']);
    }
}
