<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email with the admin web reset link. The token is only in this email, never stored in plain text. */
final class StaffPasswordResetNotification extends Notification implements ShouldQueue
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
        return config('identity.staff.password_reset_url').'?'.http_build_query(['token' => $this->token]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = (int) config('identity.staff.password_reset_minutes');

        return (new MailMessage)
            ->subject('Reset your KiranaMart admin password')
            ->line('We received a request to reset the password of your KiranaMart admin account.')
            ->action('Reset password', $this->resetUrl())
            ->line("This link works once and expires in {$minutes} minutes.")
            ->line('If you did not ask for this, you can ignore this email; your password stays the same.');
    }
}
