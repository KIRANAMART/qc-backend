<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email with the customer web reset link. The token is only in this email, never stored in plain text. */
final class CustomerPasswordResetNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function resetUrl(): string
    {
        return config('identity.customer.password_reset_url').'?'.http_build_query(['token' => $this->token]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = (int) config('identity.customer.password_reset_minutes');

        return (new MailMessage)
            ->subject('Reset your KiranaMart password')
            ->line('We received a request to set a new password for your KiranaMart account.')
            ->action('Set new password', $this->resetUrl())
            ->line("This link works once and expires in {$minutes} minutes.")
            ->line('If you did not ask for this, you can ignore this email; your password stays the same.');
    }
}
