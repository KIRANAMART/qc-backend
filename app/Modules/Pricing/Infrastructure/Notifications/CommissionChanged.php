<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class CommissionChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $old,
        public readonly string $new,
        public readonly string $from,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject("Your KiranaMart commission is now {$this->new}")
            ->line("Old commission: {$this->old}")
            ->line("New commission: {$this->new}")
            ->line("It counts for orders placed from {$this->from}. Orders placed before that keep {$this->old}.")
            ->line('If you did not expect this, please contact KiranaMart support.');
    }
}
