<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email with the customer web "confirm your email" link. The token is only in this email. */
final class CustomerVerifyEmailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function verifyUrl(): string
    {
        return config('identity.customer.email_verify_url').'?'.http_build_query(['token' => $this->token]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $hours = (int) config('identity.customer.email_verify_hours');

        return (new MailMessage)
            ->subject('Confirm your KiranaMart email')
            ->line('Welcome to KiranaMart! Confirm your email to sign in with it.')
            ->action('Confirm email', $this->verifyUrl())
            ->line("This link works once and expires in {$hours} hours.")
            ->line('If you did not create an account, you can ignore this email.');
    }
}
